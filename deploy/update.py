#!/usr/bin/env python3
"""Install a verified WomBrix release and retain the last healthy deployment."""

import fcntl
import hashlib
import json
import os
import re
import subprocess
import sys
import time
from dataclasses import asdict, dataclass
from pathlib import Path
from urllib.request import Request, urlopen

PROJECT = Path('/usr/docker/images/wombrix')
REPOSITORY = 'wombrix/core'
STABLE_TAG = re.compile(r'v(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)')


@dataclass(frozen=True)
class Release:
    version: str
    commit: str
    image: str


def parse_release(tag, manifest, compose):
    if not STABLE_TAG.fullmatch(tag) or manifest.get('version') != tag[1:]:
        raise ValueError('release version does not match the stable tag')
    if not re.fullmatch(r'[0-9a-f]{40}', manifest.get('commit', '')):
        raise ValueError('invalid release commit')
    if not re.fullmatch(r'ghcr\.io/wombrix/core@sha256:[0-9a-f]{64}', manifest.get('image', '')):
        raise ValueError('invalid WomBrix image reference')
    if manifest.get('compose_sha256') != hashlib.sha256(compose).hexdigest():
        raise ValueError('Compose checksum does not match the release manifest')
    return Release(tag[1:], manifest['commit'], manifest['image'])


def download(url):
    request = Request(url, headers={'User-Agent': 'wombrix-updater'})
    with urlopen(request, timeout=30) as response:
        return response.read()


def latest_release():
    release = json.loads(download(f'https://api.github.com/repos/{REPOSITORY}/releases/latest'))
    if release['draft'] or release['prerelease']:
        raise ValueError('GitHub did not return a stable published release')
    tag = release['tag_name']
    if not STABLE_TAG.fullmatch(tag):
        raise ValueError('GitHub did not return a stable SemVer tag')
    base = f'https://github.com/{REPOSITORY}/releases/download/{tag}'
    manifest = json.loads(download(f'{base}/deployment.json'))
    compose = download(f'{base}/compose.yaml')
    commit = json.loads(download(f'https://api.github.com/repos/{REPOSITORY}/commits/{tag}'))['sha']
    parsed = parse_release(tag, manifest, compose)
    if parsed.commit != commit:
        raise ValueError('manifest commit does not match the Git tag')
    return parsed, compose


def atomic_write(path, data):
    temporary = path.with_suffix(path.suffix + '.new')
    with temporary.open('wb') as output:
        output.write(data)
        output.flush()
        os.fsync(output.fileno())
    temporary.replace(path)
    directory = os.open(path.parent, os.O_DIRECTORY)
    try:
        os.fsync(directory)
    finally:
        os.close(directory)


class Deployment:
    def __init__(self, project=PROJECT):
        self.project = project
        self.state = project / '.deployment'
        self.compose = project / 'compose.yaml'
        self.pending = self.state / 'pending'
        self.candidate = self.state / 'candidate.yaml'
        self.installed = self.state / 'installed.json'

    def command(self, release, compose, *args):
        env = dict(os.environ, WOMBRIX_IMAGE=release.image)
        command = [
            'docker', 'compose', '--project-name', 'wombrix', '--project-directory', str(self.project),
            '--env-file', str(self.project / '.env'), '-f', str(compose), *args,
        ]
        return subprocess.check_output(command, env=env, text=True, timeout=600).strip()

    def verify(self, release, compose, attempts=30):
        config = json.loads(self.command(release, compose, 'config', '--format', 'json'))
        port, = [port['published'] for port in config['services']['core']['ports'] if port['target'] == 80]
        for attempt in range(attempts):
            try:
                health = json.loads(download(f'http://127.0.0.1:{int(port)}/health'))
                container = self.command(release, compose, 'ps', '-q', 'core')
                if container and health == {'status': 'ok', 'version': release.version}:
                    image = subprocess.check_output(
                        ['docker', 'inspect', '--format', '{{.Config.Image}}', container],
                        text=True, timeout=30,
                    ).strip()
                    if image == release.image:
                        return
            except (OSError, ValueError, subprocess.SubprocessError):
                pass
            if attempt + 1 < attempts:
                time.sleep(2)
        raise RuntimeError(f'HTTP health or running digest did not match {release.version}')

    def last_good(self):
        if not self.installed.exists():
            return None
        record = json.loads(self.installed.read_bytes())
        return Release(**record['release']), bytes.fromhex(record['compose'])

    def restore(self, previous, attempted):
        if previous is None:
            self.command(attempted, self.candidate, 'down', '--remove-orphans')
            print('First installation failed. Installed release is unknown.', flush=True)
            return
        release, compose = previous
        atomic_write(self.compose, compose)
        self.command(release, self.compose, 'up', '-d', '--pull', 'never', '--remove-orphans')
        self.verify(release, self.compose)
        print(f'Restored WomBrix {release.version} ({release.image})', flush=True)

    def recover(self):
        if self.pending.exists():
            attempted = Release(**json.loads(self.pending.read_bytes()))
            self.restore(self.last_good(), attempted)
            self.pending.unlink()

    def install(self, release, compose):
        previous = self.last_good()
        if previous == (release, compose) and self.compose.exists() and self.compose.read_bytes() == compose:
            try:
                self.verify(release, self.compose, attempts=1)
            except RuntimeError:
                print(f'Repairing unhealthy WomBrix {release.version}', flush=True)
            else:
                print(f'WomBrix {release.version} already running ({release.image})', flush=True)
                return

        atomic_write(self.candidate, compose)
        config = json.loads(self.command(release, self.candidate, 'config', '--format', 'json'))
        if config['services']['core']['image'] != release.image:
            raise ValueError('Compose does not reference the published digest')
        self.command(release, self.candidate, 'pull', 'core')
        atomic_write(self.pending, json.dumps(asdict(release)).encode())

        try:
            self.command(release, self.candidate, 'up', '-d', '--pull', 'never', '--remove-orphans')
            self.verify(release, self.candidate)
            atomic_write(self.compose, compose)
            record = {'release': asdict(release), 'compose': compose.hex()}
            atomic_write(self.installed, json.dumps(record).encode())
        except Exception:
            self.recover()
            raise
        self.pending.unlink()
        print(f'Installed WomBrix {release.version} ({release.image}) from {release.commit}', flush=True)

    def update(self):
        self.state.mkdir(mode=0o700, exist_ok=True)
        with (self.state / 'lock').open('a') as lock:
            try:
                fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
            except BlockingIOError:
                print('WomBrix deployment already running.', flush=True)
                return
            self.recover()
            self.install(*latest_release())


if __name__ == '__main__':
    try:
        Deployment().update()
    except Exception as error:
        sys.exit(f'WomBrix deployment failed: {error}')

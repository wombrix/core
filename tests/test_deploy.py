import hashlib
import unittest

from deploy.update import Release, parse_release

COMPOSE = b'name: wombrix\n'
DIGEST = 'sha256:' + 'a' * 64
COMMIT = 'b' * 40


class ReleaseTest(unittest.TestCase):
    def manifest(self, **changes):
        return {
            'version': '1.2.3', 'commit': COMMIT,
            'image': f'ghcr.io/wombrix/core@{DIGEST}',
            'compose_sha256': hashlib.sha256(COMPOSE).hexdigest(),
            **changes,
        }

    def test_accepts_complete_release(self):
        result = parse_release('v1.2.3', self.manifest(), COMPOSE)
        self.assertEqual(Release('1.2.3', COMMIT, f'ghcr.io/wombrix/core@{DIGEST}'), result)

    def test_rejects_mismatched_metadata(self):
        for changes in (
            {'version': '1.2.4'}, {'commit': 'unverified'},
            {'image': 'ghcr.io/wombrix/core:latest'}, {'compose_sha256': 'wrong'},
        ):
            with self.subTest(changes=changes), self.assertRaises(ValueError):
                parse_release('v1.2.3', self.manifest(**changes), COMPOSE)

    def test_rejects_unstable_tag(self):
        with self.assertRaises(ValueError):
            parse_release('v1.2.3-rc.1', self.manifest(), COMPOSE)


class InstallationTest(unittest.TestCase):
    def setUp(self):
        from pathlib import Path
        from tempfile import TemporaryDirectory
        from deploy.update import Deployment

        directory = TemporaryDirectory()
        self.addCleanup(directory.cleanup)
        self.project = Path(directory.name)
        self.operator_env = self.project / '.env'
        self.operator_env.write_text('WOMBRIX_PORT=8123\n')
        self.data = self.project / 'data'
        self.data.mkdir()
        (self.data / 'marker').write_text('local data')
        self.deploy = Deployment(self.project)
        self.deploy.state.mkdir()
        self.commands = []
        self.bad_version = None

        def command(release, compose, *args):
            import json

            self.commands.append((release.version, args[0]))
            if args[0] == 'config':
                return json.dumps({'services': {'core': {'image': release.image}}})
            return ''

        def verify(release, compose, attempts=30):
            if release.version == self.bad_version:
                raise RuntimeError('unhealthy version')

        self.deploy.command = command
        self.deploy.verify = verify
        self.v1 = Release('1.0.0', COMMIT, f'ghcr.io/wombrix/core@{DIGEST}')
        self.v2 = Release('1.1.0', 'c' * 40, 'ghcr.io/wombrix/core@sha256:' + 'd' * 64)

    def test_successful_update_keeps_configuration_and_data_and_skips_healthy_repeat(self):
        self.deploy.install(self.v1, COMPOSE)
        new_compose = COMPOSE + b'# updated\n'
        self.deploy.install(self.v2, new_compose)
        self.assertEqual(self.deploy.last_good(), (self.v2, new_compose))
        self.assertEqual(self.deploy.compose.read_bytes(), new_compose)
        self.assertEqual(self.operator_env.read_text(), 'WOMBRIX_PORT=8123\n')
        self.assertEqual((self.data / 'marker').read_text(), 'local data')
        self.commands.clear()
        self.deploy.install(self.v2, new_compose)
        self.assertEqual(self.commands, [])

    def test_unhealthy_update_restores_last_good_pair(self):
        self.deploy.install(self.v1, COMPOSE)
        self.commands.clear()
        self.bad_version = self.v2.version
        with self.assertRaisesRegex(RuntimeError, 'unhealthy version'):
            self.deploy.install(self.v2, COMPOSE + b'# invalid\n')
        self.assertEqual(self.deploy.last_good(), (self.v1, COMPOSE))
        self.assertEqual(self.deploy.compose.read_bytes(), COMPOSE)
        self.assertEqual(self.commands, [('1.1.0', 'config'), ('1.1.0', 'pull'), ('1.1.0', 'up'), ('1.0.0', 'up')])
        self.assertFalse(self.deploy.pending.exists())

    def test_unhealthy_first_installation_leaves_no_committed_release(self):
        self.bad_version = self.v1.version
        with self.assertRaisesRegex(RuntimeError, 'unhealthy version'):
            self.deploy.install(self.v1, COMPOSE)
        self.assertIsNone(self.deploy.last_good())
        self.assertEqual(self.commands[-1], ('1.0.0', 'down'))
        self.assertFalse(self.deploy.compose.exists())

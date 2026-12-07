import http.server
import ssl
import sys
import time


class TableServer(http.server.BaseHTTPRequestHandler):
    def do_GET(self):
        if self.path == "/slow":
            time.sleep(3.5)
            return
        if self.path == "/redirect":
            self.send_response(302)
            self.send_header("Location", "/table")
            self.end_headers()
            return

        body = b"x" * 262145 if self.path == "/oversized" else b'[{"Name":"Inbox"}]'
        self.send_response(200)
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        try:
            self.wfile.write(body)
        except (BrokenPipeError, ConnectionResetError):
            pass

    def log_message(self, format, *args):
        pass


context = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
context.load_cert_chain(sys.argv[1], sys.argv[2])
with http.server.ThreadingHTTPServer(("127.0.0.1", 0), TableServer) as server:
    server.socket = context.wrap_socket(server.socket, server_side=True)
    print(server.server_port, flush=True)
    server.serve_forever()

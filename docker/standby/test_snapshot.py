import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

import snapshot as s


class SnapshotTests(unittest.TestCase):
    def test_domain_and_private_data(self):
        for url in (
            "https://example.com/fileadmin/f.jpg",
            "//other.org/fileadmin/test.png",
            "/typo3/",
            "/fileadmin/ai-chat/1.jpg",
            "/fileadmin/%2e%2e/test.css",
            "/fileadmin/%252e%252e/1.png",
            "/fileadmin/%00.jpg",
            "/fileadmin/.env",
            "javascript:test()",
            "/api/test.json",
        ):
            self.assertIsNone(s.clean(url), url)

    def test_local_references(self):
        html = """<img srcset="/fileadmin/a.jpg 320w, /fileadmin/b.jpg 1280w">
        <script src="/_assets/main.js?v=3"></script><a href="/typo3/secret.pdf">no</a>
        <video poster="/fileadmin/p.webp" src="/fileadmin/test.mp4"></video>"""
        self.assertEqual(
            set(s.links(html, "/de/")),
            {
                "/fileadmin/a.jpg",
                "/fileadmin/b.jpg",
                "/_assets/main.js",
                "/fileadmin/p.webp",
                "/fileadmin/test.mp4",
            },
        )
        self.assertEqual(
            list(s.links("src:url(../fonts/a.woff2)", "/_assets/css/fonts.css")),
            ["/_assets/fonts/a.woff2"],
        )
        self.assertEqual(
            list(s.links('import "./runtime.js"', "/_assets/main.js")),
            ["/_assets/runtime.js"],
        )

    def test_vite_and_diagram_dependencies(self):
        diagram = "/_assets/" + "a" * 32 + "/Diagrams/typo3-kaniko-en.html"
        self.assertIn(
            diagram, set(s.links(f'<iframe src="{diagram}?v=1"></iframe>', "/"))
        )
        js = 'import(`./hljs.js`);const base="/_assets/vite/diagrams/";const map={"/fileadmin/image.svg":`0123456789ab`}'
        self.assertEqual(
            set(s.links(js, "/_assets/vite/assets/app.js")),
            {
                "/_assets/vite/assets/hljs.js",
                "/_assets/vite/diagrams/0123456789ab/light/fileadmin/image.svg",
                "/_assets/vite/diagrams/0123456789ab/dark/fileadmin/image.svg",
            },
        )

    def test_bad_inventory_does_not_replace_current(self):
        with tempfile.TemporaryDirectory() as d, patch.object(s, "ROOT", Path(d)):
            old = Path(d) / "current"
            old.symlink_to("last-good")

            def empty(path, file, limit):
                file.write_text("<urlset/>")

            with patch.object(s, "fetch", empty), self.assertRaises(RuntimeError):
                s.build(Path(d) / "stage")
            self.assertEqual(old.readlink(), Path("last-good"))

    def test_artifacts_are_published_as_a_set(self):
        def fake(path, file, limit, prior=None):
            if path.endswith("/sitemap.xml"):
                prefix = path.split("sitemap-type")[0]
                routes = [prefix] + [prefix + str(i) + "/" for i in range(100)]
                file.write_text(
                    "<urlset>"
                    + "".join(
                        "<url><loc>" + s.BASE + r + "</loc></url>" for r in routes
                    )
                    + "</urlset>"
                )
            elif path.endswith("/"):
                file.write_text(
                    '<html><body><main><form action="/login/"></form></main>'
                    '<video src="/fileadmin/films/home/test.mp4"></video>'
                    '<img src="/fileadmin/photo'
                    + path.replace("/", "")
                    + '.jpg"></body></html>'
                )
                return "changed" if mixed and path == "/de/" else "stable"
            else:
                file.write_bytes(b"file")

        with (
            tempfile.TemporaryDirectory() as d,
            patch.object(s, "ROOT", Path(d)),
            patch.object(s, "fetch", fake),
        ):
            mixed = False
            current = Path(d) / "current"
            first = Path(d) / "snapshot-one"
            s.build(first)
            self.assertEqual(current.resolve(), first.resolve())
            self.assertNotIn("<form", (current / "index.html").read_text())
            self.assertIn("Wartungsarbeiten", (current / "de/index.html").read_text())
            mixed = True
            with self.assertRaises(RuntimeError):
                s.build(Path(d) / "snapshot-two")
            self.assertEqual(current.resolve(), first.resolve())
            self.assertEqual(
                (current / "fileadmin/films/home/test.mp4").read_bytes(), b"file"
            )


if __name__ == "__main__":
    unittest.main()

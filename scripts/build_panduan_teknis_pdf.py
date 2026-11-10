#!/usr/bin/env python3
import os
import sys
import subprocess
import markdown

PROJECT_ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
MD_PATH = os.path.join(PROJECT_ROOT, "docs", "panduan-teknis.md")
PDF_PATH = os.path.join(PROJECT_ROOT, "docs", "Panduan-Teknis-KaGeo.pdf")
TMP_HTML = "/tmp/kageo-panduan-teknis.html"
CHROME_PATH = "/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"

def main():
    if not os.path.exists(MD_PATH):
        print(f"Error: {MD_PATH} not found.")
        sys.exit(1)

    with open(MD_PATH, "r", encoding="utf-8") as f:
        md_content = f.read()

    # Normalize relative links for standalone PDF
    for l in ["deploy-docker.md", "deploy-subpath.md", "versioning.md", "s3-object-storage.md", "../scripts/backup.sh"]:
        md_content = md_content.replace(f"({l})", "(#)")

    body_html = markdown.markdown(
        md_content,
        extensions=["tables", "fenced_code", "sane_lists"]
    )

    version = "1.0.0"
    version_file = os.path.join(PROJECT_ROOT, "VERSION")
    if os.path.exists(version_file):
        with open(version_file, "r", encoding="utf-8") as vf:
            version = vf.read().strip()

    css = """
    @page {
        size: A4;
        margin: 18mm 16mm 18mm 16mm;
    }
    body {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        font-size: 10pt;
        line-height: 1.55;
        color: #1e293b;
    }
    h1 {
        color: #0f172a;
        font-size: 20pt;
        border-bottom: 3px solid #fed100;
        padding-bottom: 8px;
        margin-top: 0;
        margin-bottom: 12px;
    }
    h2 {
        color: #1e3a8a;
        font-size: 14pt;
        margin-top: 24px;
        margin-bottom: 8px;
        border-bottom: 1.5px solid #e2e8f0;
        padding-bottom: 4px;
        page-break-after: avoid;
    }
    h3 {
        color: #0f172a;
        font-size: 11.5pt;
        margin-top: 18px;
        margin-bottom: 6px;
        page-break-after: avoid;
    }
    h4 {
        color: #334155;
        font-size: 10.5pt;
        margin-top: 14px;
        margin-bottom: 4px;
        page-break-after: avoid;
    }
    p {
        margin: 6px 0 10px 0;
        text-align: justify;
    }
    ul, ol {
        margin: 6px 0 12px 20px;
        padding-left: 0;
    }
    li {
        margin-bottom: 3px;
    }
    table {
        border-collapse: collapse;
        width: 100%;
        margin: 12px 0;
        font-size: 9pt;
        page-break-inside: avoid;
    }
    th, td {
        border: 1px solid #cbd5e1;
        padding: 6px 10px;
        text-align: left;
        vertical-align: top;
    }
    th {
        background: #f1f5f9;
        color: #0f172a;
        font-weight: 600;
    }
    tr:nth-child(even) td {
        background: #f8fafc;
    }
    pre {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        padding: 10px 12px;
        border-radius: 6px;
        white-space: pre-wrap;
        word-break: break-word;
        font-size: 8.5pt;
        font-family: 'SFMono-Regular', Consolas, Menlo, monospace;
        page-break-inside: avoid;
        margin: 10px 0;
    }
    code {
        font-family: 'SFMono-Regular', Consolas, Menlo, monospace;
        font-size: 8.5pt;
        background: #f1f5f9;
        color: #0f172a;
        padding: 2px 4px;
        border-radius: 3px;
    }
    pre code {
        background: none;
        padding: 0;
    }
    blockquote {
        border-left: 4px solid #fed100;
        margin: 10px 0;
        padding: 6px 14px;
        color: #475569;
        background: #fffbeb;
        border-radius: 0 4px 4px 0;
    }
    hr {
        border: 0;
        border-top: 1px solid #e2e8f0;
        margin: 20px 0;
    }
    .footer-note {
        margin-top: 30px;
        border-top: 1px solid #cbd5e1;
        padding-top: 10px;
        font-size: 8.5pt;
        color: #64748b;
        display: flex;
        justify-content: space-between;
    }
    """

    full_html = f"""<!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="utf-8">
        <title>Panduan Teknis Aplikasi KaGeo</title>
        <style>{css}</style>
    </head>
    <body>
        {body_html}
        <div class="footer-note">
            <span>Kementerian Energi dan Sumber Daya Mineral — Badan Geologi — Museum Geologi</span>
            <span>KaGeo v{version}</span>
        </div>
    </body>
    </html>"""

    with open(TMP_HTML, "w", encoding="utf-8") as f:
        f.write(full_html)

    print("Generating PDF via Chrome headless...")
    cmd = [
        CHROME_PATH,
        "--headless",
        "--disable-gpu",
        "--no-pdf-header-footer",
        f"--print-to-pdf={PDF_PATH}",
        f"file://{TMP_HTML}"
    ]

    res = subprocess.run(cmd, stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True)
    if res.returncode != 0:
        print("Error generating PDF:", res.stderr)
        sys.exit(1)

    if os.path.exists(PDF_PATH):
        size_kb = os.path.getsize(PDF_PATH) / 1024
        print(f"Success! PDF created at: {PDF_PATH} ({size_kb:.1f} KB)")
    else:
        print("Error: output PDF not found.")
        sys.exit(1)

    if os.path.exists(TMP_HTML):
        os.remove(TMP_HTML)

if __name__ == "__main__":
    main()


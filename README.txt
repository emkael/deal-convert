usage: python2 deal-converter.py [-h] [--jfr] [--columns COLUMNS]
                                 [--orientation {Landscape,Portrait}]
                                 INPUT_FILE [OUTPUT_FILE [OUTPUT_FILE ...]]

Universal converter for bridge deal formats

positional arguments:
  INPUT_FILE            Input file path
  OUTPUT_FILE           Output file path(s)

optional arguments:
  -h, --help            show this help message and exit
  --jfr                 For PBN file, write only JFR DD fields
  --columns COLUMNS     For HTML and PDF files, print-out column count
  --orientation {Landscape,Portrait}
                        For PDF files, page orientation

Supported formats: BER BHG BRI CDS CSV DGE DLM DUP LIN PBN RZD TXT.
Formats are auto-detected based on file extension.
To display deals on STDOUT, provide "-" as an output file name.
To print deals to HTML file, use *.html output file.
To print deals to PDF file, use *.pdf output file.
To get a dump of internal representation of the dealset, use *.raw output file.
TXT format is a text file containing BBO HandViewer URLs, one board/URL per line.

PDF output requires wkhtmltopdf in a patched-qt version.

---

If you don't want to deal with python2, there's an option to run it in a Docker
container, with basic HTTP API exposed.

For details, see: README-API.md

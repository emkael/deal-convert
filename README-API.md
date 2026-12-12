`docker/` directory contains everything you need to run deal-convert in a runtime environemnt that's as cozy as it is isolated: a Docker container that can contain the sad reality of having to run python2 in the second quarter of the 21st century.

You need to expose container's 80 TCP port and can run format conversion a-a-S.

The API is rather simple, it answers POST requests on URL:

`/[input_format]/[output_format_1],[output_format_2][,...]/`

where `[input_format]` and `[output_format_X]` are lowercase file extensions of supported file formats.

You can also provide the following URL query parameters:

 * `jfr` - if set to non-false value, it's equivalent to the `--jfr-only` command line option
 * `analyze` - if set to non-false value, switches on double-dummy analysis
 * `columns` and `orientation` for PDF rpintout settings, accordingly to the command line parameters

The input file should be sent as the POST request body, in all its binary glory.

The output is a JSON-formatted package - a dictionary:

 * with special `_warnings` key for input warnings
 * with output format file extensions as keys
 * each file format extension entry is an object with either `error` or `content` property, with optional `warnings` list
 * `content` property for each format is base64-encoded

Examples:

`curl -X POST --data-binary '@boards.rzd' http://localhost:8044/rzd/pbn/?jfr=1` converts KOPS boards file to PBN without long analysis fields (JFR-only fields)

`curl -X POST --data-binary '@boards.pbn' http://localhost:8044/pbn/html,pdf/?analyze=1&orientation=Landscape&columns=6` prints HTML and PDF tables of a PBN file

---

`And the droning engine throbs in time with your beating heart.`

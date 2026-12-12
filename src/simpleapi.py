from base64 import b64encode
from BaseHTTPServer import HTTPServer, BaseHTTPRequestHandler
from io import BytesIO
from urlparse import urlparse, parse_qsl
import copy, json, logging, os

from dealconvert import DealConverter


class WarningHandler(logging.Handler):
    def __init__(self, *args, **kwargs):
        logging.Handler.__init__(self, *args, **kwargs)
        self.warnings = []

    def emit(self, record):
        if record.levelno == logging.WARNING:
            self.warnings.append(record.message)

    def clear(self):
        self.warnings = []


class DealConvertRequestHandler(BaseHTTPRequestHandler):

    def __init__(self, *args, **kwargs):
        logging.basicConfig()
        self.warning_handler = WarningHandler(level=logging.WARNING)
        logging.getLogger().addHandler(self.warning_handler)
        BaseHTTPRequestHandler.__init__(self, *args, **kwargs)

    def parse_path(self):
        urlparts = urlparse(self.path)
        path = urlparts.path.strip('/').split('/')
        if len(path) != 2:
            logging.error('Invalid URL: %' %(self.path))
            raise ValueError
        path[1] = path[1].split(',')
        params = dict(parse_qsl(urlparts.query))
        return tuple(path) + (params,)

    def fetch_input_file(self):
        length = int(self.headers.get('Content-Length', 0))
        if length:
            return self.rfile.read(length)
        return None

    def _output(self, http_code, message=None, headers={}):
        self.send_response(http_code)
        if http_code != 200 and message:
            logging.error(message)
        for header, value in headers.iteritems():
            self.send_header(header, value)
        self.end_headers()
        if message:
            self.wfile.write(message)
        self.wfile.write('\n')
        self.wfile.close()

    def do_POST(self):
        # parse request URL
        try:
            input_format, output_formats, params = self.parse_path()
        except ValueError:
            return self._output(404)

        # retrieve input file from request body
        input_content = self.fetch_input_file()
        if not input_content:
            logging.error('Empty POST content')
            return self._output(411)

        # parse URL query params
        converter_params = {
            'orientation': params.get('orientation', None),
            'columns': 6,
            'jfr_only': True
        }
        try:
            converter_params['jfr_only'] = bool(int(params.get('jfr', 0)))
        except ValueError:
            # treat all non-numeric values as True
            converter_params['jfr_only'] = True
        try:
            converter_params['columns'] = int(params.get('columns', 6))
        except ValueError:
            # ignore non-numeric values, leave the default
            pass
        converter_params['orientation'] = params.get('orientation', 'Landscape')

        # set up input and output converters
        converter = DealConverter(**converter_params)
        try:
            input_converter = converter.detect_format('.%s' % (input_format))
        except RuntimeError:
            return self._output(400, 'Invalid input format: %s\n' % (input_format))
        output_converters = []
        for out in output_formats:
            try:
                output_converters.append(
                    converter.detect_format('.%s' % (out)))
            except RuntimeError:
                return self._output(400, 'Invalid output format: %s\n' % (out))

        # do the actual conversion
        try:
            # parse input
            parsed_input = input_converter.parse_content(
                BytesIO(input_content))

            response = {}

            # append input warnings, if any, to the response
            if self.warning_handler.warnings:
                response['_warnings'] = copy.copy(self.warning_handler.warnings)
            self.warning_handler.clear()

            # generate output formats
            for idx, format_converter in enumerate(output_converters):
                try:
                    res_buffer = BytesIO()
                    try:
                        format_converter.analyze = bool(int(params.get('analyze', 0)))
                    except ValueError:
                        # treat all non-numeric values as true
                        format_converter.analyze = True
                    format_converter.output_content(res_buffer, parsed_input)
                    response[output_formats[idx]] = {
                        'content': b64encode(res_buffer.getvalue())
                    }
                    if self.warning_handler.warnings:
                        response[output_formats[idx]]['warnings'] = copy.copy(
                            self.warning_handler.warnings)
                    self.warning_handler.clear()
                except Exception as ex:
                    logging.error(str(ex))
                    response[output_formats[idx]] = {
                        'error': str(ex)
                    }

            return self._output(200, json.dumps(response), headers={'Content-Type': 'application/json'})
        except RuntimeError as ex:
            return self._output(400, str(ex))


if __name__ == '__main__':
    httpd = HTTPServer(('', int(os.getenv('DEALCONVERT_API_PORT', 80))), DealConvertRequestHandler)
    httpd.serve_forever()

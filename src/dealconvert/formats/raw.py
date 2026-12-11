import json

from . import DealFormat
from .. import dto

class RAWFormat(DealFormat):

    @property
    def suffix(self):
        return '.raw'

    def parse_content(self, content):
        raise NotImplementedError

    def output_content(self, out_file, dealset):
        out_file.write(
            json.dumps([deal.__dict__ for deal in dealset])
        )

#!/bin/bash
cd $(dirname $0)
./build.sh
docker run -p 127.0.0.1:8044:80 deal-convert:latest

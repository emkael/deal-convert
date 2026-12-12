<?php

error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');

set_time_limit(600);

session_start();

define('CACHEPATH', realpath(__DIR__ . DIRECTORY_SEPARATOR . 'cache'));
define('API_URL', rtrim(getenv('DEALCONVERT_API_URL') ?: 'http://localhost:8044', '/'));

function _get_rand_string($length=30) {
    return substr(bin2hex(random_bytes($length/2+1)), 0, $length);
}

function _get_file_id() {
    while (TRUE) {
        $output_id = _get_rand_string();
        $output_path = CACHEPATH . DIRECTORY_SEPARATOR . $output_id;
        if (!file_exists($output_path)) {
            return [$output_id, $output_path];
        }
    }
}

function _print_response($obj) {
    echo json_encode($obj);
    die();
}

function _detect_format($filename) {
    $parts = explode('.', $filename);
    return array_last($parts);
}

function _get_output_name($input_name, $output_format) {
    $parts = explode('.', $input_name);
    if (count($parts) > 1) {
        array_pop($parts);
    }
    array_push($parts, $output_format);
    return implode('.', $parts);
}

function _api_request($input_format, $output_formats, $content, $params=NULL) {
    $request_url = API_URL .
                   sprintf('/%s/%s', $input_format, implode(',', $output_formats));
    if ($params) {
        $request_url .= '?' . http_build_query($params);
    }
    $api = curl_init();
    curl_setopt_array(
        $api,
        [
            CURLOPT_URL => $request_url,
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_POST => TRUE,
            CURLOPT_POSTFIELDS => $content
        ]
    );
    $resp = curl_exec($api);
    $info = curl_getinfo($api);
    if ($info && $info['http_code'] !== 200) {
        throw new Exception($resp);
    }
    return json_decode($resp);
}

function handle_upload() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        die();
    }

    $params = json_decode(file_get_contents('php://input'));
    if (!$params) {
        http_response_code(400);
        die();
    }

    if (!isset($_SESSION['tokens'])) {
        $_SESSION['tokens'] = [];
    }

    header('Content-Type: application/json');

    $return_obj = [
        'name' => NULL,
        'warnings' => [],
        'error' => NULL,
        'files' => []
    ];

    try {
        $return_obj['name'] = $params->name;

        $input_format = _detect_format($params->name);
        $content = base64_decode($params->content);

        $raw_data = _api_request($input_format, ['raw'], $content);
        if (!$raw_data || !isset($raw_data->raw->content)) {
            throw new Exception(
                'Cannot parse input file' .
                (isset($raw_data->error) ? ': ' . $raw_data->error : ''));
        }
        $dealset = json_decode(base64_decode($raw_data->raw->content));
        if (!$dealset) {
            throw new Exception('Dealset is empty');
        }

        if (isset($raw_data->_warnings)) {
            $return_obj['warnings'] = $raw_data->_warnings;
        }

        if (isset($params->display_deals) && $params->display_deals) {
            $preview_obj = [];
            foreach ($dealset as $board) {
                $deal_preview = [
                    'number' => $board->number,
                    'conditions' => ['n','e','s','w'][$board->dealer],
                    'hands' => []
                ];
                foreach (['NS', 'EW'] as $pair) {
                    if ($board->vulnerable->$pair) {
                        $deal_preview['conditions'] .= '-' . strtolower($pair);
                    }
                }
                $deal_preview['hands'] = $board->hands;
                array_push($preview_obj, $deal_preview);
            }
            $return_obj['preview'] = $preview_obj;
        }
    } catch(Exception $e) {
        $return_obj['error'] = $e->getMessage();
        _print_response($return_obj);
    }

    $converter_params = [
        'columns' => 4,
        'orientation' => 'Portrait'
    ];
    if (isset($params->analyze_deals) && $params->analyze_deals) {
        $converter_params['analyze'] = 1;
    }

    $conversion_data = _api_request($input_format, $params->output, $content, $converter_params);

    foreach ($params->output as $output_type) {
        $output_name = _get_output_name($params->name, $output_type);
        $output_return = [
            'name' => $output_name,
            'link' => NULL,
            'warnings' => [],
            'error' => NULL
        ];
        if (isset($conversion_data->$output_type->error)) {
            $output_return['error'] = $conversion_data->$output_type->error;
        } else {
            $output_path = _get_file_id();
            $output_id = $output_path[0];
            $output_path = $output_path[1];
            $output_return['link'] = sprintf('download/%s', $output_id);
            if (isset($conversion_data->$output_type->warnings)) {
                $output_return['warnings'] = $conversion_data->$output_type->warnings;
            }
            $token = _get_rand_string(16);
            file_put_contents(
                $output_path,
                json_encode([
                    'token' => $token,
                    'name' => $output_name,
                    'content' => $conversion_data->$output_type->content
                ])
            );
            $_SESSION['tokens'][$output_id] = $token;
        }
        array_push($return_obj['files'], $output_return);
    }
    _print_response($return_obj);
}

function handle_download($uri_parts) {
    if (!$uri_parts) {
        http_response_code(404);
        die();
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(400);
        die();
    }

    if (!isset($_SESSION['tokens'])) {
        http_response_code(404);
        die();
    }

    $output_id = $uri_parts[0];

    if (!isset($_SESSION['tokens'][$output_id])) {
        http_response_code(404);
        die();
    }

    $output_path = CACHEPATH . DIRECTORY_SEPARATOR . $output_id;

    if (!file_exists($output_path)) {
        http_response_code(404);
        die();
    }

    $output = json_decode(file_get_contents($output_path));

    if ($output->token !== $_SESSION['tokens'][$output_id]) {
        http_rseponse_code(404);
        die();
    }

    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename=' . $output->name);
    echo base64_decode($output->content);
    die();
}

$uri_parts = array_filter(explode('/', trim($_REQUEST['url'], '/')));
if (!count($uri_parts)) {
    http_response_code(404);
    die();
}

try {
    if ($uri_parts[0] === 'upload') {
        handle_upload();
    } elseif ($uri_parts[0] == 'download') {
        array_shift($uri_parts);
        handle_download($uri_parts);
    } else {
        http_response_code(404);
        die();
    }
} catch (Exception $e) {
    http_response_code(500);
    echo $e->message;
    die();
}

?>

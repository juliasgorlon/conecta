<?php
return [
    'db' => ['host'=>'127.0.0.1','porta'=>3306,'nome'=>'conecta','usuario'=>'conecta','senha'=>'TROQUE-ESTA-SENHA'],
    'upload' => [
        'max_bytes' => 10 * 1024 * 1024,
        'permitidos' => [
            'pdf'=>['application/pdf'],
            'png'=>['image/png'], 'jpg'=>['image/jpeg'], 'jpeg'=>['image/jpeg'],
            'doc'=>['application/msword','application/octet-stream'],
            'docx'=>['application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/zip'],
            'xls'=>['application/vnd.ms-excel','application/octet-stream'],
            'xlsx'=>['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','application/zip'],
            'ppt'=>['application/vnd.ms-powerpoint','application/octet-stream'],
            'pptx'=>['application/vnd.openxmlformats-officedocument.presentationml.presentation','application/zip'],
        ],
    ],
    'senha_padrao' => 'Abc@123',
];

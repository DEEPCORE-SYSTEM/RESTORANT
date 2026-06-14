<?php

return [
    'required' => ':attribute 字段是必需的。',
    'unique' => ':attribute 已被使用。',
    'numeric' => ':attribute 字段必须是数字。',
    'email' => ':attribute 字段必须是有效的电子邮件地址。',
    'min' => [
        'string' => ':attribute 字段必须至少包含 :min 个字符。',
        'numeric' => ':attribute 字段必须至少为 :min。',
    ],
    'max' => [
        'string' => ':attribute 字段不能超过 :max 个字符。',
        'numeric' => ':attribute 字段不能大于 :max。',
    ],
    'attributes' => [
        'nombre' => '名称',
        'descripcion' => '描述',
        'precio' => '价格',
        'email' => '电子邮件',
        'password' => '密码',
    ],
];


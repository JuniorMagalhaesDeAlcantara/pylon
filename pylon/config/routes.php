<?php
// "MÉTODO /caminho" => "Controller@acao"
// {id} captura números. Tudo que não estiver aqui responde 404.
return [
    'GET /'            => 'DashboardController@index',
    'GET /login'       => 'AuthController@loginForm',
    'POST /login'      => 'AuthController@login',
    'POST /logout'     => 'AuthController@logout',
    'GET /alunos'      => 'AlunoController@index',
    'GET /alunos/{id}' => 'AlunoController@show',
];

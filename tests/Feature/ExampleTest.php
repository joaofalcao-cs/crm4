<?php

// A página inicial deve abrir o fluxo de autenticação sem mostrar a página de boas-vindas.
test('home redirects visitors to login', function () {
    $response = $this->get(route('home'));

    $response->assertRedirect(route('login'));
});

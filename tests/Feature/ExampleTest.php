<?php

test('root URL redirects to login', function () {
    $response = $this->get('/');
    $response->assertRedirect(route('login'));
});
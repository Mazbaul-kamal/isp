<?php

it('restricts the queue dashboard and its API to signed-in super administrators', function () {
    $this->get('/horizon')->assertRedirect(route('login'));
    $this->actingAs(userWithRole('ISP Owner'))->get('/horizon')->assertForbidden();
    $this->getJson('/horizon/api/stats')->assertForbidden();
    $this->actingAs(userWithRole('Super Admin'))->get('/horizon')->assertOk();
});

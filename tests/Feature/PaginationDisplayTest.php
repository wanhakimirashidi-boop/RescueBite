<?php

use Illuminate\Pagination\LengthAwarePaginator;

test('pagination shows a small range around the current page', function () {
    $records = new LengthAwarePaginator([], 470, 10, 20, [
        'path' => '/admin/dashboard',
        'pageName' => 'reservations_page',
        'query' => ['vendor_page' => 2],
    ]);

    $view = $this->view('admin.partials.pagination', [
        'records' => $records,
        'paginationLabel' => 'Recent reservations pages',
    ]);

    $view->assertSee('Page 20 of 47')
        ->assertSee('reservations_page=19', false)
        ->assertSee('reservations_page=21', false)
        ->assertSee('vendor_page=2', false)
        ->assertSee('&hellip;', false)
        ->assertDontSee('reservations_page=10', false);
});

test('pagination keeps first and last pages available near the ends', function () {
    foreach ([1, 47] as $currentPage) {
        $records = new LengthAwarePaginator([], 470, 10, $currentPage, ['path' => '/dashboard']);
        $view = $this->view('partials.pagination-numbers', [
            'records' => $records,
            'pageClass' => 'consumer-pagination-page',
            'currentClass' => 'consumer-pagination-current',
        ]);

        $view->assertSee('>1<', false)
            ->assertSee('>47<', false)
            ->assertSee('&hellip;', false)
            ->assertDontSee('>20<', false);
    }
});

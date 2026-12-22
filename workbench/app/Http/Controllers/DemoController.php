<?php

declare(strict_types=1);

namespace Workbench\App\Http\Controllers;

use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

class DemoController extends Controller
{
    public function index(): Response
    {
        // Никаких пропсов вручную не передаём:
        // данные pwa попадают в page.props.pwa автоматически
        // через автошаринг пакета (+ middleware pwa.inertia).
        return Inertia::render('Home');
    }

    public function offline(): Response
    {
        return Inertia::render('Offline');
    }
}

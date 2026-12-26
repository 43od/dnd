<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\DiceRollRepository;
use App\Services\DiceService;
use App\Core\Auth;

class DiceController extends Controller
{
    private DiceService $dice;
    private DiceRollRepository $repo;

    public function __construct()
    {
        $this->dice = new DiceService();
        $this->repo = new DiceRollRepository();
    }

    public function index(): void
    {
        $recent = $this->repo->recent(20);
        $this->render('dice/index', [
            'recent' => $recent,
            'title'  => 'Кубы',
        ]);
    }

    public function roll(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $count    = (int)($_POST['count'] ?? 1);
        $sides    = (int)($_POST['sides'] ?? 20);
        $modifier = (int)($_POST['modifier'] ?? 0);
        $reason   = trim($_POST['reason'] ?? '') ?: null;

        try {
            $result = $this->dice->roll($count, $sides, $modifier);

            $this->repo->save([
                'user_id' => Auth::id() ?? 1,
                'sides'     => $sides,
                'count'     => $count,
                'modifier'  => $modifier,
                'total'     => $result['total'],
                'rolls'     => $result['rolls'],
                'reason'    => $reason,
            ]);

            echo json_encode(['ok' => true, 'result' => $result]);
        } catch (\InvalidArgumentException $e) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        }
    }
}
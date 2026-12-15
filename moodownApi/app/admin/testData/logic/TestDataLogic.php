<?php

namespace app\admin\testData\logic;

use app\common\BasicLogic;

class TestDataLogic extends BasicLogic
{
    public function summary(): array { return $this->service->summary(); }
    public function generate(string $confirmation): array { return $this->service->generate($confirmation); }
    public function cleanup(string $confirmation): array { return $this->service->cleanup($confirmation); }
}

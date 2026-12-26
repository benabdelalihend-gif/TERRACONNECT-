
<?php

require_once __DIR__ . '/../models/AgroModel.php';

class AgroController
{
    private AgroModel $agroModel;

    public function __construct()
    {
        $this->agroModel = new AgroModel();
    }

    public function evaluerActivite(string $activite, ?array $prevision): array
    {
        return $this->agroModel->evaluerActiviteSelonMeteo(
            $activite,
            $prevision
        );
    }
}

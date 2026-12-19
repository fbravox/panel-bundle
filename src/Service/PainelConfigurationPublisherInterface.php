<?php

declare(strict_types=1);

namespace Novosga\PanelBundle\Service;

use Novosga\Entity\PainelInterface;

interface PainelConfigurationPublisherInterface
{
    public function configurationChanged(PainelInterface $painel): void;
}

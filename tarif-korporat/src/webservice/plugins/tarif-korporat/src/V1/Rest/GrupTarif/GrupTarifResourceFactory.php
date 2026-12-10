<?php
namespace TarifKorporat\V1\Rest\GrupTarif;

class GrupTarifResourceFactory
{
    public function __invoke($services)
    {
        return new GrupTarifResource();
    }
}

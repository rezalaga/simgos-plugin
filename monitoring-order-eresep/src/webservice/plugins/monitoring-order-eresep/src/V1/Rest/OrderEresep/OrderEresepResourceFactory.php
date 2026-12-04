<?php
namespace MonitoringOrderEresep\V1\Rest\OrderEresep;

class OrderEresepResourceFactory
{
    public function __invoke($services)
    {
        return new OrderEresepResource();
    }
}

<?php
declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Repository;

/** @tier core  @source WF Workflow  @requires PHP 8.1+ */
trait TemporalQueryTrait
{
    public function applyPublishWindow(\CriteriaCompo $criteria, string $publishField = 'date_publish', string $expireField = 'date_expire'): void
    {
        $now = (string) time();
        $criteria->add(new \Criteria($publishField, $now, '<='));
        $expireCriteria = new \CriteriaCompo(new \Criteria($expireField, '0'));
        $expireCriteria->add(new \Criteria($expireField, $now, '>'), 'OR');
        $criteria->add($expireCriteria);
    }

    public function getPublishedCriteria(string $publishField = 'date_publish', string $expireField = 'date_expire'): \CriteriaCompo
    {
        $criteria = new \CriteriaCompo();
        $this->applyPublishWindow($criteria, $publishField, $expireField);
        return $criteria;
    }
}

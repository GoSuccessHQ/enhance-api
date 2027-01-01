<?php

declare(strict_types=1);

namespace GoSuccess\Enhance\DTO;

use GoSuccess\Enhance\Base\AbstractDto;

/**
 * DTO for the CgroupLimits schema.
 *
 * Null means "no limit", so a limit that was set to null or read as null is
 * sent as null. A limit that was never set is left out of the request.
 */
class CgroupLimits extends AbstractDto
{
    public ?float $nproc = null {
        set {
            $this->nproc = $value;
            $this->setNull('nproc');
        }
    }

    public ?float $memoryLimit = null {
        set {
            $this->memoryLimit = $value;
            $this->setNull('memoryLimit');
        }
    }

    public ?float $iops = null {
        set {
            $this->iops = $value;
            $this->setNull('iops');
        }
    }

    public ?float $ioBandwidth = null {
        set {
            $this->ioBandwidth = $value;
            $this->setNull('ioBandwidth');
        }
    }

    public ?float $virtualCpus = null {
        set {
            $this->virtualCpus = $value;
            $this->setNull('virtualCpus');
        }
    }

    public ?float $swapLimit = null {
        set {
            $this->swapLimit = $value;
            $this->setNull('swapLimit');
        }
    }
}

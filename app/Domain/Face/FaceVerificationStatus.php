<?php

namespace App\Domain\Face;

enum FaceVerificationStatus: string
{
    case Verified = 'verified';
    case Rejected = 'rejected';
    case Unavailable = 'unavailable';
}

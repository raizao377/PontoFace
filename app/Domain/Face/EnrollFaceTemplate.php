<?php

namespace App\Domain\Face;

use App\Models\Ponto\FaceTemplate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class EnrollFaceTemplate
{
    public const MODEL_VERSION = 'auraface-v1';

    public function __construct(
        private readonly RemoteFaceEmbedder $embedder,
        private readonly FaceTemplateCipher $cipher,
    ) {}

    /**
     * @param  array<int, string>  $photos
     */
    public function execute(User $user, array $photos): FaceTemplate
    {
        if ($user->empresa_id === null) {
            throw new RuntimeException('User is not assigned to a company.');
        }

        $vectors = $this->embedder->enroll($photos);
        $encrypted = $this->cipher->encrypt($vectors, $user->empresa_id, $user->id, self::MODEL_VERSION);

        return DB::transaction(fn (): FaceTemplate => FaceTemplate::withoutGlobalScopes()->updateOrCreate(
            ['empresa_id' => $user->empresa_id, 'user_id' => $user->id],
            [
                ...$encrypted,
                'model_version' => self::MODEL_VERSION,
                'consented_at' => now(),
                'revoked_at' => null,
            ],
        ));
    }

    public function revoke(User $user): bool
    {
        if ($user->empresa_id === null) {
            return false;
        }

        return FaceTemplate::withoutGlobalScopes()
            ->where('empresa_id', $user->empresa_id)
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->update(['encrypted_vectors' => '', 'revoked_at' => now()]) === 1;
    }
}

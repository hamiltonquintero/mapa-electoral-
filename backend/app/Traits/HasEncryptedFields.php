<?php

namespace App\Traits;

use App\Services\EncryptionService;

trait HasEncryptedFields
{
    /**
     * Cifrar un campo delegando a EncryptionService (AES-256-GCM).
     */
    public function encryptField(string $value): string
    {
        return app(EncryptionService::class)->encrypt($value);
    }

    /**
     * Descifrar un campo delegando a EncryptionService.
     */
    public function decryptField(?string $encrypted): ?string
    {
        if (empty($encrypted)) {
            return null;
        }

        try {
            return app(EncryptionService::class)->decrypt($encrypted);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Generar hash ciego para búsqueda (HMAC-SHA256).
     */
    public function generateBlindIndex(string $value): string
    {
        return app(EncryptionService::class)->generateBlindIndex($value);
    }

    /**
     * Obtener campos cifrados definidos en el modelo.
     */
    protected function getEncryptedFields(): array
    {
        return $this->encrypted ?? [];
    }

    /**
     * Boot del trait - interceptar get/set.
     */
    protected static function bootHasEncryptedFields()
    {
        // Cifrar al guardar
        static::saving(function ($model) {
            foreach ($model->getEncryptedFields() as $field) {
                if (isset($model->attributes[$field]) && !empty($model->attributes[$field])) {
                    if (!self::looksEncrypted($model->attributes[$field])) {
                        $model->attributes[$field] = $model->encryptField($model->attributes[$field]);
                    }
                }
            }
        });
    }

    /**
     * Verificar si un valor ya está cifrado.
     */
    protected static function looksEncrypted(string $value): bool
    {
        return app(EncryptionService::class)->looksEncrypted($value);
    }
}

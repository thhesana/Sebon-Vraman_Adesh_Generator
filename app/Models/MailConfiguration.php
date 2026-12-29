<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Mail sending configuration: a single row in dbo.MailConfiguration (database/sql/mail_configuration.sql),
 * edited on the Configuration page by super admins. SendMail switches the travel notification mails
 * on or off; SenderEmail / SenderName replace MAIL_SENDER_EMAIL / MAIL_SENDER_NAME from .env.
 */
class MailConfiguration extends Model
{
    protected $table = 'MailConfiguration';

    protected $primaryKey = 'MailConfiguration_id';

    public $timestamps = false;

    protected $fillable = ['SendMail', 'SenderEmail', 'SenderName', 'updatedBy', 'updateddate'];

    protected $casts = ['SendMail' => 'boolean'];

    /**
     * The stored row; when the table is missing or empty, an unsaved row with the .env values and
     * sending switched on, so mail keeps working exactly as before the table existed.
     */
    public static function current(): self
    {
        try {
            $row = static::query()->orderBy('MailConfiguration_id')->first();
        } catch (Throwable $e) {
            report($e);
            $row = null;
        }

        return $row ?? new static([
            'SendMail' => true,
            'SenderEmail' => config('mail.sender_email'),
            'SenderName' => config('mail.sender_name'),
        ]);
    }
}

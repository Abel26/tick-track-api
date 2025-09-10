<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @OA\Schema(
 *     schema="Ticket",
 *     title="Ticket",
 *     description="Ticket model",
 *     @OA\Property(property="id", type="integer", format="int64", example=1),
 *     @OA\Property(property="user_id", type="integer", format="int64", example=1),
 *     @OA\Property(property="code", type="string", example="TIC-12345"),
 *     @OA\Property(property="title", type="string", example="Issue with login"),
 *     @OA\Property(property="description", type="string", example="I can't log in."),
 *     @OA\Property(property="status", type="string", enum={"open", "in_progress", "resolved"}, example="open"),
 *     @OA\Property(property="priority", type="string", enum={"low", "medium", "high"}, example="medium"),
 *     @OA\Property(property="compeleted_at", type="string", format="date-time", example="2025-08-26T12:00:00Z"),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2025-08-26T12:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2025-08-26T12:00:00Z")
 * )
 */
class Ticket extends Model
{
    protected $fillable = [
        'user_id',
        'code',
        'title',
        'description',
        'status',
        'priority',
        'compeleted_at',
    ];


    public function user() {
        return $this->belongsTo(User::class);
    }

    public function ticketReplies() {
        return $this->hasMany(TicketReply::class);
    }
}

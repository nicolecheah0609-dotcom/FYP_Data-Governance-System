<?php
namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use App\Models\AuditLog;

class NewAuditLog implements ShouldBroadcast
{
    use InteractsWithSockets, SerializesModels;

    public $log;

    public function __construct(AuditLog $log)
    {
        $this->log = $log;
    }

    public function broadcastOn()
    {
        return new Channel('audit-log');
    }
}
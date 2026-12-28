<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SomeoneTradingItem implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $itemId;
    public $initiatorUserId;
    public $initiatorUserName;

    public function __construct($itemId, $initiatorUserId, $initiatorUserName)
    {
        $this->itemId = $itemId;
        $this->initiatorUserId = $initiatorUserId;
        $this->initiatorUserName = $initiatorUserName;
    }

    public function broadcastOn()
    {
        return new Channel('item-view.' . $this->itemId);
    }

    public function broadcastAs()
    {
        return 'SomeoneTradingItem';
    }
}
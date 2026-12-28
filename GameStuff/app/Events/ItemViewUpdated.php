<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ItemViewUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $itemId;
    public $viewerCount;

    public function __construct($itemId, $viewerCount)
    {
        $this->itemId = $itemId;
        $this->viewerCount = $viewerCount;
    }

    public function broadcastOn()
    {
        return new Channel('item-view.' . $this->itemId);
    }

    public function broadcastAs()
    {
        return 'ItemViewUpdated';
    }
}
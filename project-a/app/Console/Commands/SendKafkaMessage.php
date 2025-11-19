<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Junges\Kafka\Facades\Kafka;

class SendKafkaMessage extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-kafka-message';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a test message to Kafka topic';

    /**
     * Execute the console command.
     */
    public function handle()
    {
   $this->info('Producing message to Kafka...');

        // Send a message
        Kafka::publish('kafka') // or your broker name from config/kafka.php
            ->onTopic('test-topic')
            ->withBodyKey('message', 'Hello from Project A!')
            ->send();

        $this->info('✅ Message sent successfully!');
    }
}

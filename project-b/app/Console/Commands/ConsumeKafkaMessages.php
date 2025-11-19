<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Junges\Kafka\Facades\Kafka;

class ConsumeKafkaMessages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:consume-kafka-messages';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Consume messages from Kafka topic test-topic';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting Kafka consumer...');

        // Kafka::consumer(['test-topic'], null, 'kafka') // topics array, groupId null (uses default), broker 'kafka'
        //     ->withHandler(function ($message) {
        //         $this->info('📩 Received message: ' . json_encode($message->getBody()));
        //     })
        //     ->build()
        //     ->consume();

Kafka::consumer(['products'], 'service-b-group', 'kafka')
    ->withHandler(function ($message) {
        $body = $message->getBody();
        echo "📩 Message: " . ($body['message'] ?? '') . "\n";
        echo "📦 Product: " . json_encode($body['product'] ?? []) . "\n";
    })
    ->build()
    ->consume();
    }
}

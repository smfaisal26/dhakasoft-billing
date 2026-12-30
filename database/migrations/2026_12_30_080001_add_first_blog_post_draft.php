<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Puts the first blog post in the admin panel as a draft. The live site is never seeded, so it comes with the migrations.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('posts')->insert([
            'title' => 'Bulk SMS Price in Bangladesh: What You Really Pay For',
            'slug' => 'bulk-sms-price-in-bangladesh',
            'description' => 'How bulk SMS pricing works in Bangladesh: masking and non-masking rates, message length, Bangla text, and how to work out the cost of a campaign.',
            'picture' => 'services/bulk-sms.jpg',
            'body' => <<<'MARKDOWN'
Bulk SMS is sold at a rate per message, so comparing prices looks easy. Then the first campaign goes out and costs twice what you expected. The rate is only one part of the bill. The type of sender, the length of your text and the language you write in matter just as much.

This guide explains each part, so that you can work out the cost of a campaign before you send it.

## Masking or non-masking

There are two kinds of bulk SMS, and each has its own rate.

- **Non-masking SMS** arrives from a phone number. It is usually the cheaper kind.
- **Masking SMS** shows a name, such as your brand, in place of the number. It usually costs more, and the name has to be requested and approved before you can use it.

If your customers already know you and the message says who it is from, non-masking is often enough. Masking is worth the extra cost when people need to trust the sender at a glance, for example with payment or account messages.

## Message length changes the price

You are charged for each SMS part, not for each message you write. One part holds a fixed number of characters:

| Text | One SMS | Each part of a longer message |
| --- | --- | --- |
| English | 160 characters | 153 characters |
| Bangla | 70 characters | 67 characters |

So an English message of 161 characters is charged as two SMS. Spaces and punctuation count too.

**One Bangla letter or emoji changes the whole message.** The full text is then counted at 70 characters, even if the rest is in English. An offer of 150 English characters is one SMS. Add a single emoji and it becomes three.

## How to work out the cost of a campaign

Use this simple formula:

**Number of contacts × SMS parts × rate per SMS = cost**

Suppose you have 2,000 contacts and a rate of ৳0.50. This rate is only an example to show the sum, not our price.

- A short message of one part: 2,000 × 1 × 0.50 = ৳1,000
- The same offer written in two parts: 2,000 × 2 × 0.50 = ৳2,000

Shortening the text by a few words can cut the bill in half.

## What to ask before you buy

A low rate does not tell you everything. Ask any provider these questions:

1. Is the rate for masking or non-masking SMS?
2. Is VAT included, or added later?
3. What is the smallest amount I can recharge?
4. Does my balance expire, and when?
5. Are there extra charges for setup, the online panel or the API?

## Five ways to spend less

- **Write the text first, then count it.** Aim for one part whenever you can.
- **Clean your list.** Remove wrong and repeated numbers, because you pay for every message sent.
- **Send to the right group.** An offer for one area does not need to go to everyone.
- **Check the language.** Bangla is often clearer for your customers, but keep it short.
- **Send a test to yourself.** It is the cheapest way to catch a mistake.

## See our current packages

Our [Bulk SMS packages](/bulk-sms) show the rate per SMS, the recharge amount, the number of SMS you get and the validity, so you can compare them side by side. If you are not sure which one fits, call us with the size of your contact list and a sample message, and we will help you work it out.
MARKDOWN,
            'published_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};

<?php

namespace App\Services;

/**
 * The free tools of the public website, in English. Free services and downloads are FreeItems, from the admin panel.
 *
 * "title" and "description" of a tool are what Google shows, so keep them near 47 and 155 characters.
 */
class FreeContent
{
    public const TITLE = 'Free Online Tools';

    public const DESCRIPTION = 'Free online tools for everyday business work: count SMS characters, make a QR code, compress an image and create a strong password. No sign-up needed.';

    /**
     * address => tool. Each has its form and script in resources/views/free/{address}.blade.php.
     *
     * @var array<string, array{name: string, text: string, title: string, description: string, icon: string, steps: list<string>, faq: list<array{0: string, 1: string}>, service?: array{0: string, 1: string}}>
     */
    public const TOOLS = [
        'sms-counter' => [
            'name' => 'SMS Character Counter',
            'text' => 'See how many SMS your message will use, in Bangla or English.',
            'title' => 'SMS Character Counter for Bangla and English',
            'description' => 'Free SMS character counter for Bangla and English. See the length of your message, how many SMS it will be charged as, and how many characters are left.',
            'icon' => 'M4 5h16v11H9l-5 4V5Zm4 4h8M8 12h5',
            'steps' => ['Type or paste your message in the box.', 'Check the number of SMS and the characters left.', 'Shorten the message if it goes just over the limit.'],
            'faq' => [
                ['How many characters fit in one SMS?', 'One English SMS holds 160 characters and one Bangla SMS holds 70. A longer message is split into parts of 153 characters in English or 67 in Bangla, and each part is charged as one SMS.'],
                ['Why does my English message count as Unicode?', 'One character outside the standard SMS alphabet, such as a Bangla letter, an emoji or a curly quotation mark, changes the whole message to Unicode. The limit then drops to 70.'],
                ['Do spaces and new lines count?', 'Yes. Each space and each new line counts as one character. A few symbols, such as € and [ ], count as two in an English message.'],
            ],
            'service' => ['bulk-sms', 'Ready to send it to your customers?'],
        ],
        'qr-code-generator' => [
            'name' => 'QR Code Generator',
            'text' => 'Make a QR code with your own logo and company name.',
            'title' => 'Free QR Code Generator with Logo',
            'description' => 'Free QR code generator with your logo and company name. Make a code for a website, WhatsApp, phone number or text, then download it as PNG or SVG.',
            'icon' => 'M4 4h6v6H4V4Zm10 0h6v6h-6V4ZM4 14h6v6H4v-6Zm10 0h2v2h-2v-2Zm4 0h2v2h-2v-2Zm-4 4h2v2h-2v-2Zm4 0h2v2h-2v-2Z',
            'steps' => ['Choose Website, WhatsApp, Phone call or Text, and type it in.', 'Add your company name and logo if you want them.', 'Press Download, or choose SVG for printing.'],
            'faq' => [
                ['Does the QR code expire?', 'No. Your text is stored in the picture itself, so the code keeps working. If it holds a link, that web page must stay online.'],
                ['Will it still scan with my logo in the middle?', 'Yes, in most cases. The logo is kept small and the code carries extra data to make up for the part it covers. Test it with a phone before you print.'],
                ['Should I choose PNG or SVG?', 'The Download button gives a PNG, which suits Facebook, websites and documents. SVG stays sharp at any size, so it is better for banners and other printed work.'],
                ['How do I make sure that it scans?', 'Keep the white border, print it dark on a light background, and test it with a phone before you print many copies.'],
            ],
            'service' => ['graphics-video-editing', 'Need a banner or visiting card for it?'],
        ],
        'image-compressor' => [
            'name' => 'Image Compressor',
            'text' => 'Make a photo smaller for your website, email or a form.',
            'title' => 'Free Image Compressor for JPG, PNG and WebP',
            'description' => 'Free image compressor for JPG, PNG and WebP. Make a photo smaller for your website, email or an online form. Your picture is never uploaded to a server.',
            'icon' => 'M4 5h16v14H4V5Zm0 11 5-5 4 4 2-2 5 5M15 9h.01',
            'steps' => ['Choose a photo from your phone or computer.', 'Move the quality slider, and pick a smaller width if you need one.', 'Compare the size and download the new picture.'],
            'faq' => [
                ['Is my photo uploaded?', 'No. The work is done in your own browser, so the photo does not leave your device.'],
                ['Which quality should I use?', 'Around 75% suits most photos. Go lower if a form asks for a very small file, and look at the preview before you download.'],
                ['Why is the new file bigger than the old one?', 'The picture was probably compressed already, or is a simple drawing saved as PNG. Lower the quality, choose a smaller width or keep the original.'],
            ],
            'service' => ['website-development', 'Want a website that loads quickly?'],
        ],
        'password-generator' => [
            'name' => 'Password Generator',
            'text' => 'Create a strong, random password in one click.',
            'title' => 'Free Strong Password Generator',
            'description' => 'Free strong password generator. Choose the length and the kinds of characters, then copy a random password. It is made in your browser and never saved.',
            'icon' => 'M6 11h12v9H6v-9Zm2 0V8a4 4 0 0 1 8 0v3m-4 3v3',
            'steps' => ['Choose the length. 16 or more is a good start.', 'Pick the kinds of characters you want.', 'Copy the password and save it in a password manager.'],
            'faq' => [
                ['Do you save the passwords?', 'No. The password is made in your own browser. It is not sent to us or stored anywhere.'],
                ['How long should a password be?', 'Use at least 12 characters, and 16 or more for email, banking and hosting accounts. Length matters more than unusual symbols.'],
                ['Can I use one password everywhere?', 'Better not. If one website leaks it, your other accounts are open too. Use a different password for each account.'],
            ],
            'service' => ['hosting', 'Looking for hosting for your website?'],
        ],
    ];
}

<?php

namespace App\Services;

/**
 * The written content of the public website, in English. "home" is the front page, the other keys are those of HomeController::SERVICES.
 *
 * "title" and "description" are what Google shows, so keep them near 47 and 155 characters.
 */
class WebsiteContent
{
    /** @var array<string, array{title: string, description: string, heading: string, intro: list<string>, sections: list<array{0: string, 1: string}>, faq: list<array{0: string, 1: string}>, h1?: string, related?: list<string>}> */
    public const PAGES = [
        'home' => [
            'title' => 'Web Development, Domain & Hosting in Bangladesh',
            'description' => 'Website and software development, domain registration, cPanel hosting, bulk SMS and digital marketing for businesses in Bangladesh, from one team in Dhaka.',
            'heading' => 'Web development, domain, hosting and bulk SMS in Bangladesh',
            'intro' => [
                'Dhaka Soft is an IT company in Dhaka. We build websites, software and mobile apps, register domain names, host websites and email, and help businesses reach their customers through bulk SMS and digital marketing.',
                'You can take a single service or start from nothing: choose a name, put a website on it, then tell people about it. Because the domain, the hosting and the website come from the same place, you have one number to call when something needs to change.',
            ],
            'sections' => [
                ['Start with a domain and hosting', 'Search for a name at the top of this page, then pick a cPanel hosting package for your website and business email. Prices are listed on the site, and you can order online.'],
                ['Get a website, software or an app', 'Tell us how your business works and what you want people to be able to do. We reply with a price and a timeline before any work begins.'],
                ['Bring in customers', 'Send offers by bulk SMS, run Facebook, Instagram and Google ads, and improve your website so that it can be found in search.'],
            ],
            'faq' => [
                ['Do I need a domain and hosting before you build my website?', 'No. We can set up both as part of the website. If you already have a domain or hosting, tell us and we will plan around them.'],
                ['How do I get a price for a website, software or an app?', 'Call or email us with a short description of what you need. The price depends on the pages and features, so we look at the details first.'],
                ['Where do I manage my services?', 'In your online account. Your services, domains, invoices and support tickets are all there.'],
            ],
        ],
        'website-development' => [
            'title' => 'Website Development in Bangladesh',
            'description' => 'Website development in Bangladesh for companies, shops and organisations. Mobile-friendly business websites and online shops, with domain and hosting included.',
            'heading' => 'Website development for businesses in Bangladesh',
            'intro' => [
                'Many customers look a business up online before they call or visit. A good website answers their first questions: what you sell, what it costs, where you are and how to reach you.',
                'We design and build websites for companies, shops, schools and other organisations. Each one is planned around what your visitors come to do, whether that is to read about you, send an enquiry or place an order.',
            ],
            'sections' => [
                ['Business and organisation websites', 'Pages for your services, your work, your team and your contact details, written and arranged so that a visitor finds the answer quickly.'],
                ['E-commerce websites', 'An online shop with products, prices and an order form, so customers can buy without having to message you first.'],
                ['Made for mobile first', 'Most people will open your site on a phone. We check the layout on small and large screens, so text is readable and buttons are easy to tap.'],
                ['Domain and hosting included', 'We can launch the site on your own domain name with hosting in place, so you do not have to arrange them separately.'],
            ],
            'faq' => [
                ['How much does a website cost in Bangladesh?', 'It depends on the number of pages, the design and features such as online ordering. Send us your list and we will reply with a price and a timeline.'],
                ['What should I have ready before we start?', 'Your logo, photos, a list of services or products, and your contact details. If something is missing, we can still begin planning.'],
                ['Can you redesign my existing website?', 'Yes. Send us the address and tell us what is not working for you, and we will suggest what to keep and what to change.'],
            ],
            'related' => ['domain', 'hosting', 'seo'],
        ],
        'software-development' => [
            'title' => 'Custom Software Development in Bangladesh',
            'description' => 'Custom software development in Bangladesh: billing and invoice software, accounts, stock and sales systems, and customer management built around your work.',
            'heading' => 'Custom business software, built around the way you work',
            'intro' => [
                'When a business runs on paper registers and separate spreadsheets, the same information gets written several times and mistakes are hard to find. Software keeps it in one place, where the right people can see it.',
                'We build software for the way your business already works. We start with your daily steps, such as taking an order, making an invoice or counting stock, and turn them into simple screens.',
            ],
            'sections' => [
                ['Billing and invoice software', 'Create invoices, record payments and see who still owes you, without searching through old papers.'],
                ['Accounts, stock and sales software', 'Record what comes in and what goes out, and check your sales and stock when you need the numbers.'],
                ['Customer and staff management', 'Keep customer details and history together, and give each member of staff access only to what they need.'],
                ['Features made for you', 'If ready-made software does almost everything except the one thing you need, custom software may be the better choice.'],
            ],
            'faq' => [
                ['Is custom software better than ready-made software?', 'Not always. If a ready-made product fits your work, it is usually quicker to start with. Custom software makes sense when your process is different or you are paying for features you never use.'],
                ['How is the price decided?', 'By the number of screens, users and reports, and by any other system it must connect to. We discuss these with you first, then give a price and timeline.'],
                ['Can we begin with a small version?', 'Yes. It is often sensible to start with the part that saves the most time and add the rest later.'],
            ],
            'related' => ['app-development', 'website-development', 'hosting'],
        ],
        'app-development' => [
            'title' => 'Mobile App Development in Bangladesh',
            'description' => 'Mobile app development in Bangladesh for businesses and shops. Ordering and booking apps with a clean design, connected to your website or software.',
            'heading' => 'Mobile app development for your business',
            'intro' => [
                'An app puts your business on your customer\'s phone. It suits services that people use again and again, such as ordering, booking or checking an account.',
                'We plan the app around one or two main tasks and keep those tasks short. A customer should be able to open it, do what they came for and leave, without needing instructions.',
            ],
            'sections' => [
                ['Apps for shops and businesses', 'Show your products or services, share offers and let customers contact you from the app.'],
                ['Ordering and booking apps', 'Customers choose an item or a time and send the request. Your team sees it and follows it up.'],
                ['Connected to your website or software', 'The app can share information with your website or office software, so your staff do not have to enter the same data twice.'],
                ['Clean, easy-to-use design', 'Clear text, large buttons and few steps, so that new users can find their way without help.'],
            ],
            'faq' => [
                ['Does my business need an app or a website?', 'A website is the better first step for most businesses, because anyone can open it from a link. An app is worth adding when customers come back often.'],
                ['What do you need from me to give a price?', 'A list of what users should be able to do, the phones your customers use and any website or software the app must connect to.'],
                ['Can the app work with the system I already use?', 'Often, yes. It depends on whether that system can share its data. Tell us its name and we will check.'],
            ],
            'related' => ['software-development', 'website-development', 'graphics-video-editing'],
        ],
        'domain' => [
            'title' => 'Domain Registration in Bangladesh',
            'description' => 'Search and register a domain name in Bangladesh. Check the yearly price of each extension, see which names are free and order online in a few minutes.',
            'h1' => 'Domain Registration in Bangladesh',
            'heading' => 'Register a domain name for your business',
            'intro' => [
                'A domain is your address on the internet, like yourbusiness.com. Customers type it to reach your website, and you can use it for email addresses such as info@yourbusiness.com.',
                'Type the name you want in the search box above. You will see the extensions we sell with their yearly prices, and you can order the one you like.',
            ],
            'sections' => [
                ['How to choose a good domain name', 'Keep it short, easy to spell and close to your business name. Avoid hyphens and numbers if you can, because people forget them when they hear the name.'],
                ['Which extension to pick', '.com is the one most people remember. Others, such as .net, .org or .xyz, are useful when the .com name is taken or suits you less.'],
                ['Manage it from your account', 'Change nameservers, turn auto-renew on or off and request the transfer code from your client account.'],
            ],
            'faq' => [
                ['How long can I register a domain for?', 'From one to five years at a time. You can renew it before it expires to keep the name.'],
                ['What happens if the name is taken before you register it?', 'If the domain turns out to be unavailable after you order, you get your money back.'],
                ['Do I need hosting as well?', 'Only if you want a website or email on the domain. You can register the name now and add hosting later.'],
            ],
            'related' => ['hosting', 'website-development', 'seo'],
        ],
        'hosting' => [
            'title' => 'Web Hosting in Bangladesh with cPanel',
            'description' => 'cPanel web hosting in Bangladesh for business websites and email. Compare hosting packages and prices, order online and manage everything from one account.',
            'h1' => 'Web Hosting Packages in Bangladesh',
            'heading' => 'cPanel web hosting for websites and business email',
            'intro' => [
                'Hosting is the space where your website\'s files and email are kept, so that people can open your site at any time. Every website needs it, along with a domain name.',
                'Our hosting comes with cPanel, a control panel you open in your browser. The packages above show what is included and what each one costs.',
            ],
            'sections' => [
                ['What you can do in cPanel', 'Upload files, create databases, set up email addresses on your own domain and see how much space you are using.'],
                ['How to choose a package', 'A small company website needs little space. Choose a larger package if you have many photos, an online shop or several mailboxes with a lot of email.'],
                ['Everything in one account', 'Your hosting, domains, invoices and support tickets are in the same client account, so you can see what is due and ask for help in one place.'],
            ],
            'faq' => [
                ['Do I need a domain to buy hosting?', 'Yes, hosting is set up on a domain name. You can use one you already own or register a new one with us.'],
                ['How do I log in to my hosting?', 'When your hosting is ready, the cPanel login details are sent to your email.'],
                ['I am not technical. Can you set up the website for me?', 'Yes. Website development is one of our services, and it can include the domain and hosting.'],
            ],
            'related' => ['domain', 'website-development', 'bulk-sms'],
        ],
        'bulk-sms' => [
            'title' => 'Bulk SMS Service in Bangladesh',
            'description' => 'Bulk SMS service in Bangladesh for offers, notices and reminders. Compare SMS packages and rates, send from an online panel or connect through the API.',
            'h1' => 'Bulk SMS Packages in Bangladesh',
            'heading' => 'Send offers and notices to many customers at once',
            'intro' => [
                'An SMS reaches any mobile phone, with or without internet. That makes it useful for offers, payment reminders, exam notices, event invitations and order updates.',
                'Choose a package above to see its rate per SMS. After payment, the amount is added to your SMS balance and each message you send is charged from it.',
            ],
            'sections' => [
                ['Send from an online panel', 'Write a message, choose who gets it and send it now or schedule it for later. You can save messages you use often as templates.'],
                ['Organise your contacts', 'Keep numbers in groups, such as customers, students or staff, and import a list from a file instead of typing each number.'],
                ['Masking and non-masking SMS', 'Non-masking SMS arrives from a number. Masking SMS shows a name, such as your brand, as the sender. A brand name has to be requested and approved first.'],
                ['SMS API for developers', 'Connect your website or software to the API to send messages automatically, for example when an order is confirmed.'],
            ],
            'faq' => [
                ['How long can one SMS be?', 'One SMS holds up to 160 English characters or 70 Bangla characters. Longer messages are sent in parts, and each part is charged as an SMS.'],
                ['Can I send SMS in Bangla?', 'Yes. Remember that a Bangla message has room for fewer characters than an English one.'],
                ['Who should I send bulk SMS to?', 'Send to people who know your business and expect to hear from you, such as customers, members or students.'],
            ],
            'related' => ['digital-marketing', 'software-development', 'hosting'],
        ],
        'digital-marketing' => [
            'title' => 'Digital Marketing Service in Bangladesh',
            'description' => 'Digital marketing in Bangladesh: Facebook and Instagram ads, Google ads and page management, with campaign reports that show what your budget achieved.',
            'heading' => 'Digital marketing that starts with your customer',
            'intro' => [
                'Online advertising lets you choose who sees your message: by area, age, interest or what they are searching for. The aim is to spend your budget on people who may actually buy.',
                'We begin with your goal. More messages, more orders and more visitors each need a different kind of campaign, so we agree on one before we spend anything on ads.',
            ],
            'sections' => [
                ['Facebook and Instagram ads', 'Good for showing products to people who have not heard of you yet, with photos and videos that suit the feed, stories and reels.'],
                ['Google ads', 'Good for reaching people who are already searching for what you sell and are closer to a decision.'],
                ['Page and post management', 'Regular posts and an up-to-date page, so that people who click on your ad find an active business.'],
                ['Campaign results and reports', 'You see what was spent and what came back, which helps to decide what to continue and what to stop.'],
            ],
            'faq' => [
                ['How much should I spend on ads?', 'It depends on your product, your area and your goal. A small test first is usually better than a large budget on one untested ad.'],
                ['Are Facebook ads or Google ads better?', 'Facebook and Instagram are better for creating interest, and Google is better for people already looking for the product. Some businesses use both.'],
                ['Do I need a website to run ads?', 'Not always. Ads can lead to messages or calls. A website helps when customers want more details before they buy.'],
            ],
            'related' => ['graphics-video-editing', 'seo', 'bulk-sms'],
        ],
        'graphics-video-editing' => [
            'title' => 'Graphic Design & Video Editing in Bangladesh',
            'description' => 'Graphic design and video editing in Bangladesh: logos, brand design, social media posts, banners, product videos, promotional videos and short reels.',
            'heading' => 'Graphic design and video editing for your brand',
            'intro' => [
                'People see your design before they read your words. A clear logo, tidy posts and a well-cut video make a business easier to recognise and remember.',
                'We design for the place where the work will be seen. A shop banner, a Facebook post and a mobile reel each need a different size, a different amount of text and a different pace.',
            ],
            'sections' => [
                ['Logo and brand design', 'A logo with matching colours and lettering that you can use on your website, page, packaging and printed material.'],
                ['Social media posts and banners', 'Posts for offers, new products and special days, in one style so that followers know they are yours.'],
                ['Product and promotional videos', 'Your footage or photos edited into a video that shows the product and says why someone should want it.'],
                ['Reels and short video editing', 'Short vertical videos with captions and a strong first few seconds, made for people watching on a phone.'],
            ],
            'faq' => [
                ['What do you need from me to start?', 'Your logo if you have one, the text or offer, any photos or footage, and one or two examples of a style you like.'],
                ['Can you edit videos I record on my phone?', 'Yes. Good light, clear sound and a steady hand matter more than the camera.'],
                ['Can the designs be used in ads?', 'Yes. Tell us where the ad will run, so that we prepare the right sizes.'],
            ],
            'related' => ['digital-marketing', 'website-development', 'app-development'],
        ],
        'seo' => [
            'title' => 'SEO Service in Bangladesh',
            'description' => 'SEO service in Bangladesh to help your website get found on Google. Keyword research, page and content optimisation, technical fixes and local search.',
            'heading' => 'Search engine optimisation for websites in Bangladesh',
            'intro' => [
                'SEO, or search engine optimisation, is the work that helps Google understand your website and show it to people searching for what you offer. Unlike an ad, you do not pay for each click.',
                'We look at three things: what your customers search for, whether your pages answer it, and whether anything technical is holding the site back.',
            ],
            'sections' => [
                ['Keyword research', 'We find the words people really use, in English and Bangla, and choose the ones that match what you sell.'],
                ['Page and content optimisation', 'Clear titles, headings and text, with each page about one subject, so that both visitors and Google can follow it.'],
                ['Speed and technical fixes', 'Slow pages, broken links, missing descriptions and mobile problems are found and put right.'],
                ['Local search and Google Maps', 'If customers come to you, your address, phone number and opening hours should be correct on Google Maps and on your website.'],
            ],
            'faq' => [
                ['How long does SEO take?', 'Usually months rather than days. It depends on your site, your competition and how much needs to change.'],
                ['Can you guarantee first place on Google?', 'No, and nobody honestly can. Google decides the order. What we can do is improve the things that it looks at.'],
                ['Should I choose SEO or Google ads?', 'Ads can bring visitors soon and stop when the budget ends. SEO takes longer to build. Many businesses start with ads and work on SEO at the same time.'],
            ],
            'related' => ['website-development', 'digital-marketing', 'hosting'],
        ],
    ];
}

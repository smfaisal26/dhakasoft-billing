# DHAKA SOFT Billing

WHMCS-ধাঁচের হোস্টিং ও সার্ভিস বিলিং সফটওয়্যার, Laravel 13 + MySQL দিয়ে তৈরি। বাংলাদেশি পেমেন্ট গেটওয়ে (bKash, SSLCommerz) আর ম্যানুয়াল পেমেন্ট সাপোর্ট করে।

## ফিচার

**ক্লায়েন্ট এরিয়া**
- রেজিস্ট্রেশন, লগইন, প্রোফাইল
- প্ল্যান স্টোর থেকে অর্ডার (মাসিক/বার্ষিক, ডোমেইন সহ)
- সার্ভিস, ইনভয়েস দেখা, প্রিন্ট/PDF
- bKash, SSLCommerz (কার্ড, নগদ, রকেট ইত্যাদি) বা ম্যানুয়াল TrxID জমা দিয়ে পেমেন্ট
- সাপোর্ট টিকেট

**অ্যাডমিন প্যানেল** (`/admin`)
- ড্যাশবোর্ড: মাসিক আয়, বকেয়া, ওভারডিউ, ৬ মাসের আয়ের চার্ট
- ক্লায়েন্ট, প্রোডাক্ট/প্ল্যান, সার্ভিস ম্যানেজমেন্ট
- ইনভয়েস: কাস্টম ইনভয়েস, পেইড মার্ক, বাতিল
- পেমেন্ট: ম্যানুয়াল পেমেন্ট Approve/Reject
- টিকেটের উত্তর
- সেটিংস: কোম্পানি তথ্য, কারেন্সি, ইনভয়েস প্রিফিক্স, অটোমেশনের দিন

**অটোমেশন** (`php artisan billing:run`, প্রতিদিন সকাল ৯টায় ঢাকা সময়)
- ডিউ তারিখের X দিন আগে রিনিউয়াল ইনভয়েস তৈরি
- ডিউ তারিখের আগে ও পরে রিমাইন্ডার ইমেইল
- ডিউর Y দিন পরেও বকেয়া থাকলে সার্ভিস সাসপেন্ড
- পেমেন্ট হলে সার্ভিস অটো চালু/আনসাসপেন্ড আর পরের ডিউ তারিখ আপডেট

## লোকালি চালানো

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite     # অথবা .env-এ MySQL দিন
php artisan migrate --seed
php artisan serve
```

ব্রাউজারে `http://localhost:8000` খুলুন। অ্যাডমিন লগইন: `.env`-এর `ADMIN_EMAIL` / `ADMIN_PASSWORD` (ডিফল্ট `admin@example.com` / `admin12345` যদি সেট না করেন)। **লাইভে যাওয়ার আগে পাসওয়ার্ড বদলান।**

## cPanel শেয়ার্ড হোস্টিংয়ে ডিপ্লয়

1. cPanel থেকে MySQL ডাটাবেস ও ইউজার তৈরি করুন।
2. প্রজেক্ট ফোল্ডার (vendor সহ) `~/billing` এ আপলোড করুন, শুধু `public` ফোল্ডারের কনটেন্ট `public_html`-এ রাখুন (অথবা ডোমেইনের Document Root `~/billing/public` করে দিন)।
3. `.env` এ সেট করুন: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://billing.yourdomain.com`, `DB_CONNECTION=mysql`, `DB_*`, `MAIL_*` (cPanel SMTP), আর গেটওয়ের কী।
4. Terminal/SSH থেকে: `php artisan migrate --force --seed && php artisan config:cache && php artisan route:cache && php artisan view:cache`
5. cPanel **Cron Jobs**-এ প্রতি মিনিটে যোগ করুন:
   ```
   * * * * * cd ~/billing && php artisan schedule:run >> /dev/null 2>&1
   ```

## পেমেন্ট গেটওয়ে

| গেটওয়ে | `.env` কী | কলব্যাক URL |
|---|---|---|
| bKash Tokenized Checkout | `BKASH_APP_KEY`, `BKASH_APP_SECRET`, `BKASH_USERNAME`, `BKASH_PASSWORD`, `BKASH_SANDBOX` | অটো (`/pay/bkash/callback`) |
| SSLCommerz | `SSLCZ_STORE_ID`, `SSLCZ_STORE_PASSWORD`, `SSLCZ_SANDBOX` | অটো; IPN: `/pay/sslcommerz/ipn` |

কী না দিলে ওই গেটওয়ের বাটন লুকানো থাকবে। লাইভে যাওয়ার আগে `*_SANDBOX=false` করুন। প্রতিটি পেমেন্ট গেটওয়ের API দিয়ে যাচাই (execute / validation) করার পরই ইনভয়েস পেইড হয়।

## টেস্ট

```bash
php artisan test
```

## পরের ধাপের আইডিয়া
- cPanel/WHM API দিয়ে অটো অ্যাকাউন্ট তৈরি/সাসপেন্ড
- ডোমেইন রেজিস্ট্রার ইন্টিগ্রেশন
- Nagad সরাসরি গেটওয়ে, SMS নোটিফিকেশন
- PDF ইনভয়েস ইমেইল অ্যাটাচমেন্ট, প্রোমো কোড, ক্রেডিট ব্যালান্স

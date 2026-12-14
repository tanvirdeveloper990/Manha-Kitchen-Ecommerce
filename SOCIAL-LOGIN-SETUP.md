# Google ও Facebook দিয়ে Login — Setup

Login আর Register page-এ "Continue with Google" আর "Continue with Facebook" button আছে।
Key না দেওয়া পর্যন্ত button চাপলে বার্তা দেখাবে: "login is not set up yet"। নিচের ধাপ শেষ করলেই চালু হবে।

Live site-এর ঠিকানা ধরে নেওয়া হয়েছে: `https://rupnagar.chowdhuryit.com`। অন্য domain হলে সেটাই বসান।

## ১. Google

1. https://console.cloud.google.com এ যান → নতুন Project বানান।
2. **APIs & Services → OAuth consent screen**: App name "Faridpur Shop", support email দিন, User type **External**, তারপর **Publish app**।
3. **APIs & Services → Credentials → Create credentials → OAuth client ID**
   - Application type: **Web application**
   - Authorized redirect URI:
     - `https://rupnagar.chowdhuryit.com/auth/google/callback`
     - (local test-এর জন্য) `http://127.0.0.1:8000/auth/google/callback`
4. যে **Client ID** আর **Client Secret** পাবেন, `.env` ফাইলে বসান:

```
GOOGLE_CLIENT_ID=xxxxxxxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=xxxxxxxx
```

## ২. Facebook

1. https://developers.facebook.com/apps → **Create App** → use case **Authenticate and request data from users with Facebook Login**।
2. **Facebook Login → Settings → Valid OAuth Redirect URIs**:
   - `https://rupnagar.chowdhuryit.com/auth/facebook/callback`
3. **App settings → Basic**: Privacy Policy URL দিন (যেমন `https://rupnagar.chowdhuryit.com/policies/privacy-policy`), তারপর App-কে **Live** করুন।
4. **App ID** আর **App Secret** `.env` ফাইলে বসান:

```
FACEBOOK_CLIENT_ID=xxxxxxxx
FACEBOOK_CLIENT_SECRET=xxxxxxxx
```

## ৩. শেষ ধাপ (server-এ)

```
php artisan migrate --force
php artisan config:clear
```

## কীভাবে কাজ করে

- নতুন customer হলে Google/Facebook-এর নাম আর email দিয়ে account নিজে থেকে তৈরি হয়, তারপর সরাসরি "My account"-এ যায়।
- একই email দিয়ে আগে register করা থাকলে সেই পুরনো account-এই login হয়।
- Admin account Google/Facebook দিয়ে login করতে পারে না; admin login page ব্যবহার করতে হবে।
- Facebook account-এ email না থাকলে login হবে না, email দিয়ে register করতে বলা হবে।

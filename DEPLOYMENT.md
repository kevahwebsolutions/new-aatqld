# Deployment Guide for Andrew's Airport Transfers Booking System

## Prerequisites

1. **Vercel Account**: Sign up at [vercel.com](https://vercel.com)
2. **GitHub Account**: To host your code
3. **MySQL Database**: You'll need a cloud MySQL database (e.g., PlanetScale, Railway, or Aiven)
4. **SendGrid Account**: For email notifications
5. **Google Maps API Key**: For maps and distance calculation

## Step 1: Database Setup

### Option A: Using PlanetScale (Recommended - Free tier available)

1. Sign up at [planetscale.com](https://planetscale.com)
2. Create a new database called `aat_booking_system`
3. Click "Connect" and copy the connection details
4. Import the schema:
   ```bash
   mysql -h your-host.psdb.cloud -u your-username -p --ssl-mode=REQUIRED < database/schema.sql
   ```

### Option B: Using Railway

1. Sign up at [railway.app](https://railway.app)
2. Create a new MySQL database
3. Get connection details from the dashboard
4. Import schema using their web interface or CLI

## Step 2: Get API Keys

### SendGrid Setup
1. Sign up at [sendgrid.com](https://sendgrid.com)
2. Navigate to Settings → API Keys
3. Create a new API key with "Full Access"
4. Copy the API key

### Google Maps API
1. Go to [Google Cloud Console](https://console.cloud.google.com)
2. Create a new project or select existing
3. Enable these APIs:
   - Maps JavaScript API
   - Places API
   - Geocoding API
   - Distance Matrix API
4. Create credentials → API Key
5. Restrict the key to your domain

## Step 3: Prepare Your Code

1. **Clone/Download the project**
2. **Update configuration**:
   - Copy `.env.example` to `.env`
   - Fill in your database and API credentials

3. **Update frontend/index.html**:
   - Line 1041: Replace `YOUR_API_KEY` with your Google Maps API key
   ```html
   <script src="https://maps.googleapis.com/maps/api/js?key=YOUR_ACTUAL_API_KEY&libraries=places"></script>
   ```

4. **Update API endpoint in frontend/js/main.js** (if needed):
   ```javascript
   const API_URL = 'https://your-vercel-app.vercel.app/backend/api';
   ```

## Step 4: Deploy to Vercel

### Method 1: Using Vercel CLI (Recommended)

1. **Install Vercel CLI**:
   ```bash
   npm install -g vercel
   ```

2. **Login to Vercel**:
   ```bash
   vercel login
   ```

3. **Deploy**:
   ```bash
   cd airport-transfer-system
   vercel
   ```

4. **Follow the prompts**:
   - Set up and deploy: Yes
   - Which scope: Select your account
   - Link to existing project: No
   - Project name: aat-booking-system
   - Directory: ./
   - Override settings: No

5. **Set Environment Variables**:
   ```bash
   vercel env add DB_HOST
   vercel env add DB_NAME
   vercel env add DB_USER
   vercel env add DB_PASS
   vercel env add SENDGRID_API_KEY
   vercel env add GOOGLE_MAPS_API_KEY
   vercel env add JWT_SECRET
   ```

6. **Deploy to production**:
   ```bash
   vercel --prod
   ```

### Method 2: Using GitHub Integration

1. **Push code to GitHub**:
   ```bash
   git init
   git add .
   git commit -m "Initial commit"
   git remote add origin https://github.com/yourusername/aat-booking-system.git
   git push -u origin main
   ```

2. **Connect to Vercel**:
   - Go to [vercel.com](https://vercel.com)
   - Click "New Project"
   - Import your GitHub repository
   - Configure project:
     - Framework Preset: Other
     - Root Directory: ./
     - Build Command: (leave empty)
     - Output Directory: frontend

3. **Add Environment Variables**:
   - Go to Settings → Environment Variables
   - Add all variables from .env.example with your actual values

4. **Deploy**:
   - Click "Deploy"
   - Wait for deployment to complete

## Step 5: Post-Deployment Setup

1. **Update CORS settings** in `backend/config/config.php`:
   ```php
   $allowed_origin = 'https://your-app.vercel.app';
   ```

2. **Test the deployment**:
   - Visit your Vercel URL
   - Test booking form
   - Test email notifications
   - Test booking tracking

3. **Set up custom domain** (optional):
   - In Vercel dashboard → Settings → Domains
   - Add your domain (e.g., booking.aatqld.com)
   - Update DNS records as instructed

## Step 6: Database Migrations for Production

If you need to update the database schema:

1. Create a migration file in `database/migrations/`
2. Run via your database provider's interface
3. Keep track of applied migrations

## Troubleshooting

### Common Issues:

1. **API not working**:
   - Check environment variables in Vercel dashboard
   - Verify database connection details
   - Check Vercel function logs

2. **Emails not sending**:
   - Verify SendGrid API key
   - Check SendGrid dashboard for errors
   - Ensure FROM_EMAIL is verified in SendGrid

3. **Maps not loading**:
   - Verify Google Maps API key
   - Check API restrictions
   - Enable billing in Google Cloud

4. **Database connection failed**:
   - Verify connection string format
   - Check SSL requirements
   - Ensure IP is whitelisted (if applicable)

### Viewing Logs:
```bash
vercel logs your-deployment-url
```

## Security Checklist

Before going live:

- [ ] Change default admin password
- [ ] Use strong JWT secret
- [ ] Enable HTTPS only
- [ ] Restrict API keys to your domain
- [ ] Set up rate limiting
- [ ] Enable SQL injection protection
- [ ] Implement CAPTCHA for forms
- [ ] Set up backup strategy
- [ ] Configure error monitoring (e.g., Sentry)

## Maintenance

### Regular tasks:
- Monitor database size
- Check email delivery rates
- Review error logs
- Update dependencies
- Backup database regularly

### Updating the app:
```bash
git add .
git commit -m "Your changes"
git push
# Vercel auto-deploys on push
```

Or manually:
```bash
vercel --prod
```

## Support

For issues or questions:
- Check Vercel documentation: https://vercel.com/docs
- Database issues: Check your provider's docs
- Email issues: https://docs.sendgrid.com

## Additional Features to Consider

1. **Payment Integration**: 
   - Stripe or PayPal for online payments
   - Update booking flow to handle payments

2. **SMS Notifications**:
   - Twilio integration for SMS alerts

3. **Admin Dashboard**:
   - Create separate admin interface
   - Add analytics and reporting

4. **Mobile App**:
   - React Native or Flutter app
   - Use same backend API

## License

This project is proprietary to Andrew's Airport Transfers.

---

**Note**: Remember to keep your API keys and credentials secure. Never commit them to version control.

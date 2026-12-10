# The Warrior Mind Website

Landing page and Razorpay checkout for The Warrior Mind paid masterclass (thewarriormind.in).

## Structure

| Path | Purpose |
| --- | --- |
| `index.html` | Landing page |
| `thank-you.html` | Post-payment confirmation page |
| `api/config.php` | Shared config, `.env` loader, Razorpay API helper |
| `api/create-order.php` | Creates a Razorpay order |
| `api/verify-payment.php` | Verifies the payment signature and forwards the lead |
| `.htaccess` | Blocks dotfiles, maps `/api/*` to the `.php` files |

## Deploying

The repository root is the web root (`public_html` on Hostinger).

1. Deploy the repository contents into `public_html`.
2. Copy `.env.example` to `.env` in the same folder and fill in the real Razorpay keys and webhook URL.

`.env` is intentionally not in the repository. Requires PHP with cURL and Apache `mod_rewrite`.

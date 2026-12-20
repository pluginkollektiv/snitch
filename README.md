# Snitch #

Network monitor for WordPress. Connection overview for monitoring and controlling outgoing data traffic.

## Description ##
Network monitor for WordPress with connection overview for controlling and regulating data traffic from your site.

### Trust, But Verify ###
*Snitch* monitors and logs the outgoing data stream of your WordPress site. It records every outbound connection from WordPress and provides a log table for administrators.

Use the request log to block an entire domain or the script that made a request. Snitch highlights blocked requests in the log.

To block a single URL before any requests appear, enter it in **Exact URL** above the Snitch log and select **Block URL**. The scheme, host, port, path and query string must match exactly. For example, blocking `https://example.com/api/report` leaves `https://example.com/api/status` and `https://example.com/api/report?page=2` accessible unless another rule applies. Clearing the log keeps your rules. Select **Remove** beside a saved URL to delete its rule.

*Snitch* is a perfect tool to “listen in” on outbound communication. It is also suitable to early recognize any malware and tracking software installed.

### Summary ###
*Snitch* writes a log of both authorized and blocked attempts of connectivity. An overall view provides transparency and lets you control outgoing connections initialized by plugins, themes, or WordPress.

### In A Nutshell ###
* neat interface
* displays target URL and source file
* features grouping, sorting, searching
* visual highlighting of blocked requests
* show POST variables with a simple click
* block or unblock connections by exact URL, domain or file
* monitors communication in back-end and front-end
* delete all entries by pressing a button
* free of charge, no advertising

### Support ###
* Community support via the [support forums on wordpress.org](https://wordpress.org/support/plugin/snitch)
* We don’t handle support via e-mail, Twitter, GitHub issues etc.

### Contribute ###
* Active development of this plugin is handled [on GitHub](https://github.com/pluginkollektiv/snitch).
* Pull requests for documented bugs are highly appreciated.
* If you think you’ve found a bug (e.g. you’re experiencing unexpected behavior), please post at the [support forums](https://wordpress.org/support/plugin/snitch) first.
* If you want to help us translate this plugin you can do so [on WordPress Translate](https://translate.wordpress.org/projects/wp-plugins/snitch).

### Donate ###
[Donate via Paypal](https://www.paypal.com/cgi-bin/webscr?cmd=_donations&business=TD4AMD2D8EMZW)

### Credits ###
* Author: [Sergej Müller](https://sergejmueller.github.io/)
* Maintainers: [pluginkollektiv](https://pluginkollektiv.org/)

## Installation ##
* If you don’t know how to install a plugin for WordPress, [here’s how](https://wordpress.org/support/article/managing-plugins/).

### Requirements ###
* PHP 5.2.4 or greater
* WordPress 3.8 or greater


## Frequently Asked Questions ##
Please have a look [in the FAQ pages](https://snitch.pluginkollektiv.org/documentation#faq).

A complete documentation is available on [pluginkollektiv.org](https://snitch.pluginkollektiv.org/documentation/).


## Changelog ##
[Changelog](./CHANGELOG.md).

# Instagram and Threads worker

Publishing, incoming webhook events (messages, comments, mentions) and automatic AI replies run as jobs on the
`social` queue.

You need one of these two:

1. **The Laravel scheduler (required anyway).** Every minute it starts a short worker while the `social` queue has
   jobs. Posts then go out within about a minute. Add this line to the crontab of the user that runs the website:

   ```
   * * * * * cd /var/www/dhanode_new && php artisan schedule:run >> /dev/null 2>&1
   ```

2. **A dedicated worker (recommended when the inbox is busy).** Replies to Instagram messages then go out within
   seconds instead of up to a minute.

   ```
   sudo cp deployment/social/dhanode-social.service /etc/systemd/system/
   sudo systemctl daemon-reload
   sudo systemctl enable --now dhanode-social
   ```

   Check `WorkingDirectory` first: it must be the live release folder.

After every deployment, restart the workers so they load the new code:

```
php artisan queue:restart
```

Check the setup at any time (it never calls Meta and never prints secrets):

```
sudo -u www-data php artisan social:check
```

The full guide is in `docs/social-media-deployment.md`.

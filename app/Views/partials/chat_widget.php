<?php if (! \App\Controllers\Chat::enabled()) { return; } ?>
<div class="chat-widget" data-chat>
  <button class="chat-launcher" type="button" aria-expanded="false" aria-controls="chat-box" data-chat-toggle>
    <?= icon('chat') ?><span class="visually-hidden">Live chat with our team</span>
    <span class="chat-unread d-none" data-chat-unread aria-label="unread messages"></span>
  </button>
  <section class="chat-box" id="chat-box" role="dialog" aria-labelledby="chat-title" hidden>
    <header class="chat-box-head">
      <div>
        <h2 class="chat-box-title" id="chat-title">Chat with our team</h2>
        <p class="chat-box-sub">Leave a message and we will reply here.</p>
      </div>
      <button class="chat-close" type="button" aria-label="Close chat" data-chat-toggle><?= icon('close') ?></button>
    </header>
    <div class="chat-box-log" data-chat-log aria-live="polite">
      <div class="chat-line chat-line-in"><div class="chat-text"><?= e(setting('chat_greeting') ?: 'Hello! How can we help you?') ?></div></div>
    </div>
    <form class="chat-start" data-chat-start novalidate>
      <div class="hp-field" aria-hidden="true"><label for="chat-website">Website</label><input id="chat-website" name="website" tabindex="-1" autocomplete="off"></div>
      <label class="visually-hidden" for="chat-name">Your name</label>
      <input class="form-control form-control-sm" id="chat-name" name="name" placeholder="Your name" autocomplete="name" maxlength="120" required>
      <label class="visually-hidden" for="chat-mobile">Mobile number</label>
      <input class="form-control form-control-sm" id="chat-mobile" name="mobile" type="tel" placeholder="Mobile number" autocomplete="tel" maxlength="16" required>
      <label class="visually-hidden" for="chat-message">Message</label>
      <textarea class="form-control form-control-sm" id="chat-message" name="message" rows="2" placeholder="How can we help?" maxlength="1000" required></textarea>
      <button class="btn btn-primary btn-sm w-100" type="submit">Start chat</button>
      <p class="chat-privacy">We use your name and number only to reply to you.</p>
    </form>
    <form class="chat-send d-none" data-chat-send novalidate>
      <label class="visually-hidden" for="chat-body">Message</label>
      <textarea class="form-control form-control-sm" id="chat-body" name="body" rows="1" placeholder="Type a message…" maxlength="1000" required></textarea>
      <button class="btn btn-primary btn-sm chat-send-btn" type="submit" aria-label="Send"><?= icon('send') ?></button>
    </form>
    <div class="chat-error d-none" data-chat-error role="alert"></div>
  </section>
</div>

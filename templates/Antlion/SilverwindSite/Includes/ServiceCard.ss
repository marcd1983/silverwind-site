<%--
    A service page as a card (scope: ServiceCard). The whole card is the link.
    Style, image shape/fit, text alignment and colours come from the Services
    block, with the same markup as silverwind-blocks' Card.ss styles:
    vertical, horizontal (image beside the text from sm up) and overlay.
--%>
<% if $CardStyle == 'overlay' %>
    <article class="group relative isolate flex h-full flex-col justify-end<% if $CardFrameClass %> $CardFrameClass<% else %> min-h-80<% end_if %> $CardToneClass $CardTextAlignClass">
        <div class="absolute inset-0 -z-10 overflow-hidden rounded-box<% if not $BackgroundStyle %> bg-neutral<% end_if %>"<% if $BackgroundStyle %> style="$BackgroundStyle"<% end_if %> aria-hidden="true">
            <% if $CardImage %>
                <% with $CardImage %>
                    <img src="$URL" alt="" width="$Width" height="$Height" loading="lazy" class="size-full $Up.CardImageClass transition duration-500 group-hover:scale-105" style="object-position: $Up.BackgroundPosition">
                <% end_with %>
                <% if $CardOverlayStyle %><div class="absolute inset-0" style="$CardOverlayStyle"></div><% end_if %>
            <% end_if %>
        </div>
        <div class="flex flex-col gap-3 p-6 sm:p-8">
            <{$CardHeading} class="text-xl font-bold">
                <a href="$Link" class="after:absolute after:inset-0 after:rounded-box focus-visible:outline-none focus-visible:after:outline-2 focus-visible:after:outline-offset-2 focus-visible:after:outline-current">$Title.XML</a>
            </{$CardHeading}>
            <% if $Summary %><p class="opacity-90">$Summary.XML</p><% end_if %>
            <div class="mt-1 flex $CardJustifyClass">
                <span class="inline-flex items-center gap-2 font-semibold" aria-hidden="true">
                    <%t Antlion\\SilverwindSite\\Elements\\ElementServices.LearnMore 'Learn more' %>
                    <svg class="size-4 transition-transform group-hover:translate-x-1" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
                </span>
            </div>
        </div>
    </article>
<% else %>
    <article class="card group relative h-full overflow-hidden border border-base-300 bg-base-100 shadow-sm transition-shadow hover:shadow-md<% if $CardStyle == 'horizontal' %> sm:card-side<% end_if %> $ToneClass"<% if $BackgroundStyle %> style="$BackgroundStyle"<% end_if %>>
        <% if $CardImage %>
            <figure class="overflow-hidden bg-base-200<% if $CardStyle == 'horizontal' %> sm:w-2/5 sm:shrink-0<% end_if %>">
                <% with $CardImage %>
                    <img src="$URL" alt="" width="$Width" height="$Height" loading="lazy" class="w-full<% if $Up.CardFrameClass %> $Up.CardFrameClass h-auto<% end_if %><% if $Up.CardStyle == 'horizontal' %> sm:h-full<% end_if %> $Up.CardImageClass transition duration-500 group-hover:scale-105" style="object-position: $Up.BackgroundPosition">
                <% end_with %>
            </figure>
        <% end_if %>
        <div class="card-body gap-3 $CardTextAlignClass">
            <{$CardHeading} class="card-title text-xl $CardJustifyClass">
                <a href="$Link" class="after:absolute after:inset-0 after:rounded-box focus-visible:outline-none focus-visible:after:outline-2 focus-visible:after:outline-offset-2 focus-visible:after:outline-primary">$Title.XML</a>
            </{$CardHeading}>
            <% if $Summary %><p class="opacity-80">$Summary.XML</p><% end_if %>
            <div class="mt-auto flex pt-2 $CardJustifyClass">
                <span class="inline-flex items-center gap-2 font-semibold<% if not $BackgroundStyle %> text-primary<% end_if %>" aria-hidden="true">
                    <%t Antlion\\SilverwindSite\\Elements\\ElementServices.LearnMore 'Learn more' %>
                    <svg class="size-4 transition-transform group-hover:translate-x-1" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
                </span>
            </div>
        </div>
    </article>
<% end_if %>

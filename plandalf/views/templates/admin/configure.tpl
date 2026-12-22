{* Copyright 2026 Plandalf. Academic Free License 3.0 *}
{function name=pdGuard}
  <input type="hidden" name="pd_token" value="{$pdToken|escape:'html':'UTF-8'}">
  <input type="hidden" name="pd_shop" value="{$pdShop|intval}">
{/function}
{function name=pdField}
  <div class="form-group">
    <label for="pd_{$key|escape:'html':'UTF-8'}">{$title|escape:'html':'UTF-8'}</label>
    {if isset($pdOptions[$key])}
      <select id="pd_{$key|escape:'html':'UTF-8'}" name="pd_{$key|escape:'html':'UTF-8'}">
        {foreach $pdOptions[$key] as $code => $text}
          <option value="{$code|escape:'html':'UTF-8'}"{if $value == $code} selected{/if}>{$text|escape:'html':'UTF-8'}</option>
        {/foreach}
      </select>
    {else}
      <input type="text" id="pd_{$key|escape:'html':'UTF-8'}" name="pd_{$key|escape:'html':'UTF-8'}" value="{$value|escape:'html':'UTF-8'}">
    {/if}
  </div>
{/function}
<form method="post" class="panel">
  <h3>Shop settings</h3>
  {pdGuard}
  {pdField key='host' title='Plandalf host' value=$pdSettings.host}
  <p>Deadline timers need your shop’s own Plandalf host.</p>
  {pdField key='mode' title='Default mode' value=$pdSettings.mode}
  <p>Add your site's address in Plandalf under Settings &gt; Advanced &gt; Test domains and connect a Stripe test account. <strong>Without both the Checkout is live even when you choose Test.</strong></p>
  {pdField key='every' title='Load on every page' value=$pdSettings.every}
  <button class="btn btn-primary" name="pd_action" value="settings">Save settings</button>
</form>
<div class="panel">
  <h3>Elements</h3>
  {foreach $pdRows as $id => $item}
    <form method="post" class="form-group">
      {pdGuard}
      <input type="hidden" name="pd_id" value="{$id|escape:'html':'UTF-8'}">
      <strong>{$pdOptions.kind[$item.kind]|escape:'html':'UTF-8'}</strong>
      {$item.slug|escape:'html':'UTF-8'} · {$pdOptions.place[$item.place]|escape:'html':'UTF-8'}{if $item.place == 'product'}{if $item.product} (product {$item.product|escape:'html':'UTF-8'}){else} (every product){/if}{/if}
      {if $item.place == 'cms'}<code>[plandalf {$id|escape:'html':'UTF-8'}]</code>{/if}
      <button class="btn btn-default" name="pd_action" value="edit">Edit</button>
      <button class="btn btn-default" name="pd_action" value="toggle">{if $item.enabled}Switch off{else}Switch on{/if}</button>
      <button class="btn btn-danger" name="pd_action" value="delete" onclick="return confirm('Delete this element?')">Delete</button>
    </form>
  {foreachelse}
    <p>Add your first element below.</p>
  {/foreach}
</div>
<form method="post" class="panel">
  <h3>{if $pdId}Edit element{else}Add element{/if}</h3>
  {pdGuard}
  <input type="hidden" name="pd_id" value="{$pdId|escape:'html':'UTF-8'}">
  {pdField key='kind' title='Element type' value=$pdRow.kind}
  <p>A Buy button opens a Checkout on click. Checkout on the page displays the form directly. A Deadline timer shows time remaining.</p>
  {pdField key='slug' title='Checkout slug or link' value=$pdRow.slug}
  <p>For a Deadline timer, enter its slug instead. Use your shop’s own Plandalf host above.</p>
  {pdField key='label' title='Button text (Buy button only)' value=$pdRow.label}
  {pdField key='place' title='Where it shows' value=$pdRow.place}
  <p>For page text, save and paste the tag from the list into its own plain paragraph.</p>
  {pdField key='product' title='Product ID (product page only, optional)' value=$pdRow.product}
  <p>Leave it blank to show the element on every product. Find the ID in the first column of Catalog &gt; Products.</p>
  {pdField key='override' title='Checkout mode' value=$pdRow.override}
  <h4>Buy button options</h4>
  {pdField key='open' title='Opens as' value=$pdRow.open}
  {pdField key='size' title='Checkout size (optional)' value=$pdRow.size}
  {pdField key='timer' title='Deadline timer slug to apply (optional)' value=$pdRow.timer}
  <h4>Deadline timer options</h4>
  {pdField key='show' title='Shows as' value=$pdRow.show}
  <button class="btn btn-primary" name="pd_action" value="save">Save element</button>
</form>

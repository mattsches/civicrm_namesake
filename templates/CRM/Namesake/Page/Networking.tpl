<h3>{ts}Top 10 Contacts by Network Score{/ts}</h3>

{if $contacts}
  <table class="display">
    <thead>
    <tr>
      <th>{ts}Name{/ts}</th>
      <th>{ts}E-Mail{/ts}</th>
      <th>{ts}Phone{/ts}</th>
      <th>{ts}Network Score{/ts}</th>
    </tr>
    </thead>
    <tbody>
    {foreach from=$contacts item=contact}
      <tr>
        <td>
          <a href="{crmURL p='civicrm/contact/view' q="reset=1&cid=`$contact.id`"}">
            {$contact.display_name}
          </a>
        </td>
        <td>{$contact['email_primary.email']}</td>
        <td>{$contact['phone_primary.phone']}</td>
        <td>{$contact.network_score|string_format:"%.2f"}</td>
      </tr>
    {/foreach}
    </tbody>
  </table>
{else}
  <p>{ts}No contacts found in your network.{/ts}</p>
{/if}


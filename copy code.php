$('#send_group_chat').click(function () {
    let htmlContent = $.trim($('#group_chat_message').html());
    let textContent = $.trim($('#group_chat_message').data("emojioneArea")?.getText() || '');
    let action = 'insert_data';
    let chat_message = htmlContent !== '' ? htmlContent : textContent;
    let replyTo = $('#reply_to_id').val();

    if (chat_message !== '') {
        $.ajax({
            url: "group_chat.php",
            method: "POST",
            data: {
                chat_message: chat_message,
                action: action,
                reply_to: replyTo
            },
            success: function (data) {
                $('#group_chat_message').html('').attr('contenteditable', 'true');
                if ($('#group_chat_message')[0].emojioneArea) {
                    $('#group_chat_message')[0].emojioneArea.setText('');
                    $('#group_chat_message')[0].emojioneArea.enable();
                }

                $('#file_preview_area').html('');
                $('#uploadFile').val('');
                $('#reply_to_id').val('');
                $('#reply_preview_container').hide();

                $('#group_chat_history').html(data);
                // Optional: Scroll to bottom
                // const chatBox = $('#group_chat_history');
                // chatBox.scrollTop(chatBox[0].scrollHeight);
                setTimeout(() => {
                    const chatBox = $('#group_chat_history');
                    chatBox.scrollTop(chatBox[0].scrollHeight);
                }, 50);
            },
            // error: function (xhr, status, error) {
            //     // You may choose to handle error display here
            // }
        });
    } else {
        alert('Type something or select an image');
    }
});
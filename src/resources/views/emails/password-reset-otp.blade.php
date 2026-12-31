<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mã xác thực đặt lại mật khẩu</title>
</head>
<body style="margin:0;padding:24px 12px;background:#f4f7f5;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;">
        <tr>
            <td style="background:#004bc4;padding:24px 20px;text-align:center;">
                <div style="color:#ffffff;font-size:20px;font-weight:700;letter-spacing:.6px;line-height:1.35;">
                    STARTMAPS
                </div>
            </td>
        </tr>
        <tr>
            <td style="padding:28px 26px 22px;font-size:15px;line-height:1.65;color:#1e293b;">
                <p style="margin:0 0 14px;">Xin chào <strong>{{ $user->name }}</strong>,</p>
                <p style="margin:0 0 22px;">
                    Hệ thống nhận được yêu cầu đặt lại mật khẩu đăng nhập cho tài khoản liên kết với địa chỉ email này. Vui lòng sử dụng mã xác thực bên dưới để hoàn tất:
                </p>

                <div style="margin:0 0 22px;padding:22px 16px;background:#f8fafc;border:2px dashed #94a3b8;border-radius:12px;text-align:center;">
                    <div style="font-size:34px;font-weight:700;letter-spacing:10px;color:#004bc4;font-family:'Courier New',Courier,monospace;padding-left:10px;">
                        {{ $otp }}
                    </div>
                    <div style="margin-top:10px;font-size:13px;color:#64748b;">
                        Mã có hiệu lực trong vòng <strong>{{ $expiresMinutes }} phút</strong>
                    </div>
                </div>

                <div style="margin:0 0 6px;padding:14px 16px;background:#fef2f2;border-left:4px solid #dc2626;border-radius:6px;font-size:13.5px;line-height:1.6;color:#7f1d1d;">
                    <strong>🔒 Lưu ý bảo mật:</strong> Tuyệt đối không chia sẻ mã này cho bất kỳ ai. Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email hoặc liên hệ Quản trị viên để được hỗ trợ.
                </div>
            </td>
        </tr>
        <tr>
            <td style="padding:16px 26px 22px;border-top:1px solid #e2e8f0;text-align:center;font-size:12.5px;color:#94a3b8;line-height:1.5;">
                Đây là thư tự động từ StartMaps. Vui lòng không trả lời thư này.
            </td>
        </tr>
    </table>
</body>
</html>

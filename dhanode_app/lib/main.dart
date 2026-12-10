import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'app.dart';
import 'core/storage/secure_storage_service.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();

  // Set system UI overlay style
  SystemChrome.setSystemUIOverlayStyle(
    const SystemUiOverlayStyle(
      statusBarColor: Colors.transparent,
      statusBarIconBrightness: Brightness.dark,
      statusBarBrightness: Brightness.light,
      systemNavigationBarColor: Colors.white,
      systemNavigationBarIconBrightness: Brightness.dark,
    ),
  );

  // Initialize storage
  await StorageService().init();

  if (kReleaseMode) {
    ErrorWidget.builder = (_) => const _DhanodeRenderFallback();
  }

  runApp(
    const ProviderScope(
      child: DhanodeApp(),
    ),
  );
}

class _DhanodeRenderFallback extends StatelessWidget {
  const _DhanodeRenderFallback();

  @override
  Widget build(BuildContext context) {
    return const Material(
      color: Color(0xFFF5F8FF),
      child: SafeArea(
        child: Center(
          child: Padding(
            padding: EdgeInsets.all(28),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(
                  Icons.refresh_rounded,
                  size: 52,
                  color: Color(0xFF1769F5),
                ),
                SizedBox(height: 16),
                Text(
                  'This page could not be displayed',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: Color(0xFF0A1B39),
                    fontSize: 20,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                SizedBox(height: 8),
                Text(
                  'Please go back and open it again. Your data is safe.',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: Color(0xFF64748B),
                    height: 1.4,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

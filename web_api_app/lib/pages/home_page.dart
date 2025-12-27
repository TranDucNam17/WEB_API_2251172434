import 'package:flutter/material.dart';
import '../core/api_client.dart';
import '../core/storage.dart';
import 'data_viewer_page.dart';
import 'login_page.dart';

class HomePage extends StatefulWidget {
  const HomePage({super.key});
  @override
  State<HomePage> createState() => _HomePageState();
}

class _HomePageState extends State<HomePage> {
  bool _loading = true;
  String? _error;
  Map<String, dynamic>? _me;

  @override
  void initState() {
    super.initState();
    _loadMe();
  }

  Future<void> _loadMe() async {
    setState(() { _loading = true; _error = null; });
    try {
      final resp = await ApiClient.me();
      setState(() => _me = resp);
    } catch (e) {
      setState(() => _error = e.toString().replaceFirst('Exception: ', ''));
    } finally {
      setState(() => _loading = false);
    }
  }

  Future<void> _logout() async {
    await Storage.clearToken();
    if (!mounted) return;
    Navigator.pushReplacement(context, MaterialPageRoute(builder: (_) => const LoginPage()));
  }

  @override
  Widget build(BuildContext context) {
    final customer = _me?['customer'];

    return Scaffold(
      appBar: AppBar(
        title: const Text('Home'),
        actions: [
          IconButton(onPressed: _loadMe, icon: const Icon(Icons.refresh)),
          IconButton(onPressed: _logout, icon: const Icon(Icons.logout)),
        ],
      ),
      body: Padding(
        padding: const EdgeInsets.all(16),
        child: _loading
            ? const Center(child: CircularProgressIndicator())
            : _error != null
            ? Text('Error: $_error', style: const TextStyle(color: Colors.red))
            : Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('✅ Logged in!', style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
            const SizedBox(height: 8),
            if (customer is Map) ...[
              Text('ID: ${customer['id']}'),
              Text('Email: ${customer['email']}'),
              Text('Role: ${customer['role']}'),
            ],
            const SizedBox(height: 16),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton.icon(
                icon: const Icon(Icons.visibility),
                label: const Text('View Database'),
                onPressed: () {
                  Navigator.push(context, MaterialPageRoute(builder: (_) => const DataViewerPage()));
                },
              ),
            ),
          ],
        ),
      ),
    );
  }
}
